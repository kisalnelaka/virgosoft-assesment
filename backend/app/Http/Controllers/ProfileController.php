<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        // Read-only. This endpoint is safe to poll/refetch often.
        $assets = Asset::where('user_id', $user->id)
            ->orderBy('symbol')
            ->get(['symbol','amount','locked_amount']);

        return response()->json([
            'usd_balance' => $user->balance,
            'assets' => $assets,
        ]);
    }
}
