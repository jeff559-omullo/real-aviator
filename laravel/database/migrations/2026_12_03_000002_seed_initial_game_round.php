<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('gameresults')->count() === 0) {
            DB::table('gameresults')->insert([
                'result' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $defaults = [
            'game_status' => '0',
            'game_start_time' => now()->format('Y-m-d H:i:s'),
            'game_between_time' => '5000',
            'initial_bonus' => '0',
            'min_recharge' => '10',
        ];

        foreach ($defaults as $category => $value) {
            $setting = DB::table('settings')->where('category', $category)->first();
            if ($setting) {
                DB::table('settings')->where('category', $category)->update(['value' => $value]);
            } else {
                DB::table('settings')->insert([
                    'category' => $category,
                    'value' => $value,
                    'status' => '1',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
    }
};
