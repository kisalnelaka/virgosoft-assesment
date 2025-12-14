<?php

namespace App\Http\Controllers;

use App\Jobs\MatchOrderJob;
use App\Models\Asset;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function orderbook(Request $request)
    {
        $symbol = $request->query('symbol', 'BTC');

        // Open orders only; used for the orderbook UI.
        return Order::where('symbol', $symbol)
            ->where('status', Order::STATUS_OPEN)
            ->orderBy('created_at', 'asc')
            ->get(['id','side','price','amount','created_at']);
    }

    public function myOrders(Request $request)
    {
        // Full history: open, filled, cancelled.
        return Order::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(50);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $commissionRate = 0.015;

        $data = $request->validate([
            'symbol' => ['required','in:BTC,ETH'],
            'side' => ['required','in:buy,sell'],
            'price' => ['required','numeric','min:0.01'],
            'amount' => ['required','numeric','min:0.00000001'],
        ]);

        /**
         * This transaction is non-negotiable.
         * If you check balances outside and deduct inside, you have race conditions.
         * If you deduct without locks, you have race conditions.
         */
        $order = DB::transaction(function () use ($user, $data, $commissionRate) {

            // Lock user row: protects against double-spend for USD.
            $lockedUser = DB::table('users')
                ->where('id', $user->id)
                ->lockForUpdate()
                ->first();

            $price = (float)$data['price'];
            $amount = (float)$data['amount'];

            if ($data['side'] === 'buy') {
                /**
                 * BUY placement:
                 * escrow = volume + fee at LIMIT price.
                 */
                $usdVolume = $amount * $price;
                $feeUsd = $usdVolume * $commissionRate;
                $lockedUsd = $usdVolume + $feeUsd;

                if ((float)$lockedUser->balance < $lockedUsd) {
                    abort(422, 'Insufficient USD balance.');
                }

                DB::table('users')->where('id', $user->id)
                    ->update(['balance' => DB::raw("balance - {$lockedUsd}")]);

                return Order::create([
                    'user_id' => $user->id,
                    'symbol' => $data['symbol'],
                    'side' => 'buy',
                    'price' => $price,
                    'amount' => $amount,
                    'locked_usd' => $lockedUsd,
                    'status' => Order::STATUS_OPEN,
                ]);
            }

            /**
             * SELL placement:
             * move asset from available -> locked.
             */
            $asset = Asset::where('user_id', $user->id)
                ->where('symbol', $data['symbol'])
                ->lockForUpdate()
                ->first();

            if (!$asset || (float)$asset->amount < $amount) {
                abort(422, 'Insufficient asset balance.');
            }

            $asset->amount = (string)((float)$asset->amount - $amount);
            $asset->locked_amount = (string)((float)$asset->locked_amount + $amount);
            $asset->save();

            return Order::create([
                'user_id' => $user->id,
                'symbol' => $data['symbol'],
                'side' => 'sell',
                'price' => $price,
                'amount' => $amount,
                'locked_usd' => 0,
                'status' => Order::STATUS_OPEN,
            ]);
        });

        // Dispatch after commit. The order exists safely before matching begins.
        MatchOrderJob::dispatch($order->id);

        return response()->json($order, 201);
    }

    public function cancel(Request $request, int $id)
    {
        $user = $request->user();

        DB::transaction(function () use ($user, $id) {

            // Lock the order so cancel/match can't happen concurrently.
            $order = Order::where('id', $id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->status !== Order::STATUS_OPEN) {
                abort(422, 'Order is not open.');
            }

            if ($order->side === 'buy') {
                /**
                 * Refund exactly what we escrowed.
                 * Do not "recalculate" here; use stored locked_usd for precision and auditability.
                 */
                DB::table('users')->where('id', $user->id)->lockForUpdate()->first();

                DB::table('users')->where('id', $user->id)
                    ->update(['balance' => DB::raw("balance + {$order->locked_usd}")]);
            } else {
                /**
                 * Unlock asset back to available.
                 */
                $asset = Asset::where('user_id', $user->id)
                    ->where('symbol', $order->symbol)
                    ->lockForUpdate()
                    ->firstOrFail();

                $asset->locked_amount = (string)((float)$asset->locked_amount - (float)$order->amount);
                $asset->amount = (string)((float)$asset->amount + (float)$order->amount);
                $asset->save();
            }

            $order->status = Order::STATUS_CANCELLED;
            $order->save();
        });

        return response()->json(['ok' => true]);
    }
}
