<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('userbits', function (Blueprint $table) {
            if (!Schema::hasColumn('userbits', 'status')) {
                $table->string('status')->default('0');
            }
            if (!Schema::hasColumn('userbits', 'cashout_multiplier')) {
                $table->decimal('cashout_multiplier', 12, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('userbits', function (Blueprint $table) {
            if (Schema::hasColumn('userbits', 'status')) {
                $table->dropColumn('status');
            }
            if (Schema::hasColumn('userbits', 'cashout_multiplier')) {
                $table->dropColumn('cashout_multiplier');
            }
        });
    }
};
