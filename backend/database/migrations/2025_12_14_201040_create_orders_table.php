<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('symbol', 10);
            $table->enum('side', ['buy', 'sell']);

            // Always decimals. Floats are not welcome in finance.
            $table->decimal('price', 20, 2);
            $table->decimal('amount', 20, 8);

            /**
             * locked_usd applies to BUY orders only:
             * We reserve (amount * limit_price) + fee at placement time.
             *
             * This is the “escrow” that guarantees settlement later.
             */
            $table->decimal('locked_usd', 20, 2)->default(0);

            // open=1, filled=2, cancelled=3
            $table->tinyInteger('status')->default(1);

            $table->timestamps();

            // Index to keep orderbook queries fast
            $table->index(['symbol', 'side', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
