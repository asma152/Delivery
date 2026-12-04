<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $mainDepot = DB::table('depots')->where('code', 'IZO-1')->first();

        if (!$mainDepot) {
            DB::table('depots')->insert([
                'name' => 'Izo Depot',
                'code' => 'IZO-1',
                'location' => 'Izo Main Location',
                'status' => 'active',
                'is_default' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $mainDepot = DB::table('depots')->where('code', 'IZO-1')->first();
        }

        DB::table('depots')
            ->where('code', 'IZO-1')
            ->update([
                'is_default' => true,
                'updated_at' => now(),
            ]);

        DB::table('orders')
            ->whereIn('current_depot', [
                'IZO-2 - Central Hub',
                'IZO-3 - South Hub',
            ])
            ->update([
                'current_depot' => 'IZO-1 - Izo Depot',
            ]);

        DB::table('depots')
            ->whereIn('code', ['IZO-2', 'IZO-3'])
            ->delete();
    }

    public function down(): void
    {
        $now = now();

        if (!DB::table('depots')->where('code', 'IZO-2')->exists()) {
            DB::table('depots')->insert([
                'name' => 'Central Hub',
                'code' => 'IZO-2',
                'location' => 'Tunis Central Hub',
                'status' => 'active',
                'is_default' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (!DB::table('depots')->where('code', 'IZO-3')->exists()) {
            DB::table('depots')->insert([
                'name' => 'South Hub',
                'code' => 'IZO-3',
                'location' => 'Sfax South Hub',
                'status' => 'active',
                'is_default' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
