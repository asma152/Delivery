<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('return_operations', function (Blueprint $table) {
            if (!Schema::hasColumn('return_operations', 'shipper_id')) {
                $table->foreignId('shipper_id')
                    ->nullable()
                    ->after('status')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });

        $shipperMap = DB::table('users')
            ->whereIn('role', ['expediteur', 'shipper'])
            ->pluck('id', 'name');

        DB::table('return_operations')
            ->whereNull('shipper_id')
            ->select(['id', 'shipper_name'])
            ->orderBy('id')
            ->get()
            ->each(function ($operation) use ($shipperMap) {
                if (!$operation->shipper_name || !$shipperMap->has($operation->shipper_name)) {
                    return;
                }

                DB::table('return_operations')
                    ->where('id', $operation->id)
                    ->update([
                        'shipper_id' => $shipperMap->get($operation->shipper_name),
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('return_operations', function (Blueprint $table) {
            if (Schema::hasColumn('return_operations', 'shipper_id')) {
                $table->dropConstrainedForeignId('shipper_id');
            }
        });
    }
};
