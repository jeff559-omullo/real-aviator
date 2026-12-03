<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'image')) {
                $table->string('image')->nullable();
            }
            if (!Schema::hasColumn('users', 'status')) {
                $table->string('status')->nullable();
            }
        });

        if (DB::table('settings')->count() === 0) {
            DB::table('settings')->insert([
                ['category' => 'game_status', 'value' => '0', 'status' => '1', 'created_at' => null, 'updated_at' => null],
                ['category' => 'min_bet_amount', 'value' => '10', 'status' => '1', 'created_at' => null, 'updated_at' => null],
                ['category' => 'max_bet_amount', 'value' => '3000000', 'status' => '1', 'created_at' => null, 'updated_at' => null],
                ['category' => 'initial_bonus', 'value' => '0', 'status' => '1', 'created_at' => null, 'updated_at' => null],
                ['category' => 'min_withdrawal', 'value' => '2000', 'status' => '1', 'created_at' => null, 'updated_at' => null],
                ['category' => 'min_recharge', 'value' => '10', 'status' => '1', 'created_at' => null, 'updated_at' => null],
                ['category' => 'start_range_game_timer', 'value' => '1', 'status' => '1', 'created_at' => null, 'updated_at' => null],
                ['category' => 'end_range_game_timer', 'value' => '32', 'status' => '1', 'created_at' => null, 'updated_at' => null],
                ['category' => 'level1commission', 'value' => '1', 'status' => '1', 'created_at' => null, 'updated_at' => null],
                ['category' => 'level2commission', 'value' => '1', 'status' => '1', 'created_at' => null, 'updated_at' => null],
                ['category' => 'level3commission', 'value' => '1', 'status' => '1', 'created_at' => null, 'updated_at' => null],
            ]);
        } else {
            DB::table('settings')->where('category', 'min_recharge')->update(['value' => '10']);
            DB::table('settings')->where('category', 'initial_bonus')->update(['value' => '0']);
        }
    }

    public function down(): void
    {
    }
};
