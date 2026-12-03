<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'payment_key')) {
                $table->string('payment_key')->nullable()->unique()->after('transactionno');
            }
            if (!Schema::hasColumn('transactions', 'wave_transaction_id')) {
                $table->string('wave_transaction_id')->nullable()->unique()->after('payment_key');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['payment_key', 'wave_transaction_id']);
        });
    }
};
