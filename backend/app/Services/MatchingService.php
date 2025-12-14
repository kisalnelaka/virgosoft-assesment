<?php

namespace App\Services;

use App\Events\OrderMatched;
use App\Models\Asset;
use App\Models\Order;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MatchingService
{
    /**
     * Commission policy:
     * - 1.5% fee is charged in USD
     * - Buyer pays (consistent and easy to reason about)
     */
    private float $commissionRate = 0.015;

    public function tryMatch(int $newOrderId): void
    {
        DB::transaction(function () use ($newOrderId) {

            // Lock the incoming order so it can't be matched twice or cancelled mid-settlement.
            $newOrder = Order::lockForUpdate()->find($newOrderId);

            if (!$newOrder || $newOrder->status !== Order::STATUS_OPEN) {
                return;
            }

            /**
             * Full-match only:
             * We only match if a counter order exists with the exact same amount.
             */
            if ($newOrder->side === 'buy') {
                $counter = Order::where('symbol', $newOrder->symbol)
                    ->where('status', Order::STATUS_OPEN)
                    ->where('side', 'sell')
                    ->where('price', '<=', $newOrder->price)
                    ->where('amount', '=', $newOrder->amount)
                    ->orderBy('created_at', 'asc') // first valid counter order
                    ->lockForUpdate()
                    ->first();
            } else {
                $counter = Order::where('symbol', $newOrder->symbol)
                    ->where('status', Order::STATUS_OPEN)
                    ->where('side', 'buy')
                    ->where('price', '>=', $newOrder->price)
                    ->where('amount', '=', $newOrder->amount)
                    ->orderBy('created_at', 'asc')
                    ->lockForUpdate()
                    ->first();
            }

            if (!$counter) {
                return;
            }

            // Determine buy/sell roles.
            $buy  = $newOrder->side === 'buy'  ? $newOrder : $counter;
            $sell = $newOrder->side === 'sell' ? $newOrder : $counter;

            /**
             * Execution price:
             * We'll execute at the counter (maker) price for determinism.
             * In real markets you'd have a formal maker/taker policy.
             */
            $executionPrice = (float) $counter->price;
            $amount = (float) $buy->amount;

            $usdVolume = $amount * $executionPrice;
            $feeUsd = $usdVolume * $this->commissionRate;

            // Lock both user rows (they hold USD value).
            $buyer  = User::where('id', $buy->user_id)->lockForUpdate()->firstOrFail();
            $seller = User::where('id', $sell->user_id)->lockForUpdate()->firstOrFail();

            /**
             * Buyer settlement:
             * Buyer pre-escrowed locked_usd at placement time using their LIMIT price.
             * If execution is cheaper than the limit, refund the difference.
             *
             * totalCost = usdVolume + feeUsd
             * refund = buy.locked_usd - totalCost
             */
            $totalCost = $usdVolume + $feeUsd;
            $refund = (float)$buy->locked_usd - $totalCost;

            if ($refund < -0.01) {
                // Should never happen if escrow at limit was correct, but guardrails matter.
                throw new \RuntimeException('Escrowed USD insufficient for settlement.');
            }

            if ($refund > 0) {
                $buyer->balance = (string)((float)$buyer->balance + $refund);
                $buyer->save();
            }

            // Seller receives the USD volume (buyer pays fee).
            $seller->balance = (string)((float)$seller->balance + $usdVolume);
            $seller->save();

            /**
             * Asset transfer:
             * - Seller's locked asset decreases
             * - Buyer's available asset increases
             */
            $buyerAsset = Asset::where('user_id', $buyer->id)
                ->where('symbol', $buy->symbol)
                ->lockForUpdate()
                ->first();

            // Ensure buyer has an asset row
            if (!$buyerAsset) {
                $buyerAsset = Asset::create([
                    'user_id' => $buyer->id,
                    'symbol' => $buy->symbol,
                    'amount' => 0,
                    'locked_amount' => 0,
                ]);
                $buyerAsset->refresh();
            }

            $sellerAsset = Asset::where('user_id', $seller->id)
                ->where('symbol', $sell->symbol)
                ->lockForUpdate()
                ->firstOrFail();

            $sellerAsset->locked_amount = (string)((float)$sellerAsset->locked_amount - $amount);
            $sellerAsset->save();

            $buyerAsset->amount = (string)((float)$buyerAsset->amount + $amount);
            $buyerAsset->save();

            // Orders are now settled; mark as filled (terminal state).
            $buy->status = Order::STATUS_FILLED;
            $sell->status = Order::STATUS_FILLED;
            $buy->save();
            $sell->save();

            // Append-only trade record (audit log).
            $trade = Trade::create([
                'buy_order_id' => $buy->id,
                'sell_order_id' => $sell->id,
                'symbol' => $buy->symbol,
                'price' => $executionPrice,
                'amount' => $amount,
                'usd_volume' => $usdVolume,
                'fee_usd' => $feeUsd,
            ]);

            // Broadcast as a notification layer (frontend should still refetch truth).
            event(new OrderMatched($trade->id, $buyer->id, $seller->id));
        });
    }
}
