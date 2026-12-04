<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_settings')) {
            DB::table('app_settings')
                ->where('company_name', 'IZO Delivery')
                ->update([
                    'company_name' => 'Wassili Route',
                    'label_footer' => 'Wassili Route - Document logistique genere depuis la plateforme admin.',
                ]);
        }

        if (Schema::hasTable('depots')) {
            DB::table('depots')
                ->where('name', 'Izo Depot')
                ->update(['name' => 'Dépôt principal Wassili Route']);

            DB::table('depots')
                ->where('location', 'Izo Main Location')
                ->update(['location' => 'Lieu principal Wassili Route']);
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'current_depot')) {
            DB::table('orders')
                ->where('current_depot', 'IZO-1 - Izo Depot')
                ->update(['current_depot' => 'IZO-1 - Dépôt principal Wassili Route']);
        }

        if (Schema::hasTable('users')) {
            DB::table('users')
                ->where('name', 'Admin IZO')
                ->update(['name' => 'Admin Wassili Route']);

            DB::table('users')
                ->where('name', 'Expediteur IZO')
                ->update(['name' => 'Expediteur Wassili Route']);

            if (Schema::hasColumn('users', 'address')) {
                DB::table('users')
                    ->where('address', 'Depot principal IZO Delivery')
                    ->update(['address' => 'Dépôt principal Wassili Route']);

                DB::table('users')
                    ->where('address', 'Partenaire IZO Delivery')
                    ->update(['address' => 'Partenaire Wassili Route']);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_settings')) {
            DB::table('app_settings')
                ->where('company_name', 'Wassili Route')
                ->update([
                    'company_name' => 'IZO Delivery',
                    'label_footer' => 'IZO Delivery - Document logistique genere depuis la plateforme admin.',
                ]);
        }

        if (Schema::hasTable('depots')) {
            DB::table('depots')
                ->where('name', 'Dépôt principal Wassili Route')
                ->update(['name' => 'Izo Depot']);

            DB::table('depots')
                ->where('location', 'Lieu principal Wassili Route')
                ->update(['location' => 'Izo Main Location']);
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'current_depot')) {
            DB::table('orders')
                ->where('current_depot', 'IZO-1 - Dépôt principal Wassili Route')
                ->update(['current_depot' => 'IZO-1 - Izo Depot']);
        }

        if (Schema::hasTable('users')) {
            DB::table('users')
                ->where('name', 'Admin Wassili Route')
                ->update(['name' => 'Admin IZO']);

            DB::table('users')
                ->where('name', 'Expediteur Wassili Route')
                ->update(['name' => 'Expediteur IZO']);

            if (Schema::hasColumn('users', 'address')) {
                DB::table('users')
                    ->where('address', 'Dépôt principal Wassili Route')
                    ->update(['address' => 'Depot principal IZO Delivery']);

                DB::table('users')
                    ->where('address', 'Partenaire Wassili Route')
                    ->update(['address' => 'Partenaire IZO Delivery']);
            }
        }
    }
};
