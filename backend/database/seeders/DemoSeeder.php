<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Two accounts to test matching quickly.
        $alice = User::updateOrCreate(
            ['email' => 'alice@test.com'],
            [
                'name' => 'Alice',
                'password' => Hash::make('password'),
                'balance' => 200000,
            ]
        );

        $bob = User::updateOrCreate(
            ['email' => 'bob@test.com'],
            [
                'name' => 'Bob',
                'password' => Hash::make('password'),
                'balance' => 5000,
            ]
        );

        // Bob has BTC to sell.
        Asset::updateOrCreate(
            ['user_id' => $bob->id, 'symbol' => 'BTC'],
            ['amount' => 0.05, 'locked_amount' => 0]
        );

        // Alice has ETH (optional, just to show assets structure).
        Asset::updateOrCreate(
            ['user_id' => $alice->id, 'symbol' => 'ETH'],
            ['amount' => 5, 'locked_amount' => 0]
        );
    }
}
