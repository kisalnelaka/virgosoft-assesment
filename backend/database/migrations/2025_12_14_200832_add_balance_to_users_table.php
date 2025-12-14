<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            /**
             * AVAILABLE USD balance only.
             *
             * Locked/escrowed USD is tracked per BUY order (orders.locked_usd).
             * This is deliberate:
             * - It's auditable (each order knows exactly what it reserved)
             * - It avoids phantom funds and simplifies cancellation/refunds
             * - It keeps concurrency behavior predictable under load
             */
            $table->decimal('balance', 20, 2)->default(0)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('balance');
        });
    }
};
