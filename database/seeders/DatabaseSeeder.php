<?php

namespace Database\Seeders;

use App\Models\Depot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->firstOrNew([
            'email' => env('ADMIN_EMAIL', 'admin@wassiliroute.example'),
        ]);

        $admin->fill([
            'name' => env('ADMIN_NAME', 'Admin Wassili Route'),
            'email_verified_at' => now(),
            'password' => Hash::make(env('ADMIN_PASSWORD', 'admin123456')),
        ]);

        $admin->phone = env('ADMIN_PHONE', '22 000 000');
        $admin->role = 'admin';
        $admin->status = 'active';
        $admin->activated_at = $admin->activated_at ?? now();
        $admin->save();

        $rh = User::query()->firstOrNew([
            'email' => env('RH_EMAIL', 'rh@wassiliroute.example'),
        ]);

        $rh->fill([
            'name' => env('RH_NAME', 'Admin RH'),
            'email_verified_at' => now(),
            'password' => Hash::make(env('RH_PASSWORD', 'rh123456')),
        ]);

        $rh->phone = env('RH_PHONE', '22 500 800');
        $rh->role = 'rh';
        $rh->status = 'active';
        $rh->activated_at = $rh->activated_at ?? now();
        $rh->save();

        $finance = User::query()->firstOrNew([
            'email' => env('FINANCE_EMAIL', 'finance@wassiliroute.example'),
        ]);

        $finance->fill([
            'name' => env('FINANCE_NAME', 'Admin Finance'),
            'email_verified_at' => now(),
            'password' => Hash::make(env('FINANCE_PASSWORD', 'finance123456')),
        ]);

        $finance->phone = env('FINANCE_PHONE', '22 500 900');
        $finance->role = 'financier';
        $finance->status = 'active';
        $finance->activated_at = $finance->activated_at ?? now();
        $finance->save();

        $depotManager = User::query()->firstOrNew([
            'email' => env('DEPOT_MANAGER_EMAIL', 'responsable@wassiliroute.example'),
        ]);

        $depotManager->fill([
            'name' => env('DEPOT_MANAGER_NAME', 'Responsable Depot'),
            'email_verified_at' => now(),
            'password' => Hash::make(env('DEPOT_MANAGER_PASSWORD', 'responable123456')),
        ]);

        $depotManager->phone = env('DEPOT_MANAGER_PHONE', '22 700 700');
        $depotManager->address = env('DEPOT_MANAGER_ADDRESS', 'Depot principal Wassili Route');
        $depotManager->role = 'chef_stock';
        $depotManager->status = 'active';
        $depotManager->activated_at = $depotManager->activated_at ?? now();
        $depotManager->save();

        $shipper = User::query()->firstOrNew([
            'email' => env('SHIPPER_EMAIL', 'expediteur@wassiliroute.example'),
        ]);

        $shipper->fill([
            'name' => env('SHIPPER_NAME', 'Expediteur Wassili Route'),
            'email_verified_at' => now(),
            'password' => Hash::make(env('SHIPPER_PASSWORD', 'expediteur123456')),
        ]);

        $shipper->phone = env('SHIPPER_PHONE', '22 880 880');
        $shipper->address = env('SHIPPER_ADDRESS', 'Partenaire Wassili Route');
        $shipper->role = 'expediteur';
        $shipper->status = 'active';
        $shipper->delivered_rate = $shipper->delivered_rate ?? 8;
        $shipper->returned_rate = $shipper->returned_rate ?? 4;
        $shipper->tax_rate = $shipper->tax_rate ?? 3;
        $shipper->activated_at = $shipper->activated_at ?? now();
        $shipper->save();

        $assignedDepot = Depot::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('code')
            ->orderBy('name')
            ->first();

        if ($assignedDepot) {
            $depotManager->depots()->syncWithoutDetaching([$assignedDepot->id]);
            $shipper->depots()->syncWithoutDetaching([$assignedDepot->id]);

            if (!$assignedDepot->responsible_user_id || (int) $assignedDepot->responsible_user_id === (int) $depotManager->id) {
                $assignedDepot->responsible_user_id = $depotManager->id;
                $assignedDepot->responsible_name = $depotManager->name;
                $assignedDepot->responsible_email = $depotManager->email;
                $assignedDepot->responsible_phone = $depotManager->phone;
                $assignedDepot->save();
            }
        }
    }
}
