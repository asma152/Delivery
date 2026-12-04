<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'city')) {
                $table->string('city', 120)->nullable()->after('address');
            }

            if (!Schema::hasColumn('users', 'shipper_identity_document_path')) {
                $table->string('shipper_identity_document_path')->nullable()->after('vat_number');
            }

            if (!Schema::hasColumn('users', 'shipper_vat_document_path')) {
                $table->string('shipper_vat_document_path')->nullable()->after('shipper_identity_document_path');
            }

            if (!Schema::hasColumn('users', 'shipper_rib_document_path')) {
                $table->string('shipper_rib_document_path')->nullable()->after('shipper_vat_document_path');
            }

            if (!Schema::hasColumn('users', 'shipper_extra_fee')) {
                $table->decimal('shipper_extra_fee', 10, 2)->default(0)->after('tax_rate');
            }

            if (!Schema::hasColumn('users', 'access_scopes')) {
                $table->json('access_scopes')->nullable()->after('role');
            }

            if (!Schema::hasColumn('users', 'suspended_at')) {
                $table->timestamp('suspended_at')->nullable()->after('deactivated_at');
            }

            if (!Schema::hasColumn('users', 'last_shipper_activity_at')) {
                $table->timestamp('last_shipper_activity_at')->nullable()->after('suspended_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [
                'city',
                'shipper_identity_document_path',
                'shipper_vat_document_path',
                'shipper_rib_document_path',
                'shipper_extra_fee',
                'access_scopes',
                'suspended_at',
                'last_shipper_activity_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
