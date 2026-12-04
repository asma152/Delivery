<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (!Schema::hasColumn('users', 'governorate_delivery_rates')) {
                $table->json('governorate_delivery_rates')->nullable()->after('shipper_extra_fee');
            }

            if (!Schema::hasColumn('users', 'governorate_return_rates')) {
                $table->json('governorate_return_rates')->nullable()->after('governorate_delivery_rates');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $columns = [];

            if (Schema::hasColumn('users', 'governorate_delivery_rates')) {
                $columns[] = 'governorate_delivery_rates';
            }

            if (Schema::hasColumn('users', 'governorate_return_rates')) {
                $columns[] = 'governorate_return_rates';
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
