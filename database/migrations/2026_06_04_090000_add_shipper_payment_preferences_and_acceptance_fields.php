<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'shipper_payment_type')) {
                $table->string('shipper_payment_type', 40)
                    ->nullable()
                    ->after('shipper_extra_fee');
            }

            if (!Schema::hasColumn('users', 'shipper_payment_frequency')) {
                $table->string('shipper_payment_frequency', 40)
                    ->nullable()
                    ->after('shipper_payment_type');
            }
        });

        Schema::table('payment_operations', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_operations', 'shipper_accepted_by')) {
                $table->foreignId('shipper_accepted_by')
                    ->nullable()
                    ->after('closed_by')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('payment_operations', 'shipper_accepted_at')) {
                $table->timestamp('shipper_accepted_at')
                    ->nullable()
                    ->after('closed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payment_operations', function (Blueprint $table) {
            if (Schema::hasColumn('payment_operations', 'shipper_accepted_by')) {
                $table->dropConstrainedForeignId('shipper_accepted_by');
            }

            if (Schema::hasColumn('payment_operations', 'shipper_accepted_at')) {
                $table->dropColumn('shipper_accepted_at');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'shipper_payment_frequency')) {
                $table->dropColumn('shipper_payment_frequency');
            }

            if (Schema::hasColumn('users', 'shipper_payment_type')) {
                $table->dropColumn('shipper_payment_type');
            }
        });
    }
};
