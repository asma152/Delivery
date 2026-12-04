<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_operations', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_operations', 'validated_by')) {
                $table->foreignId('validated_by')->nullable()->after('closed_by')->constrained('users')->nullOnDelete();
            }

            if (!Schema::hasColumn('payment_operations', 'validated_at')) {
                $table->timestamp('validated_at')->nullable()->after('closed_at');
            }

            if (!Schema::hasColumn('payment_operations', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('validated_at');
            }

            if (!Schema::hasColumn('payment_operations', 'payment_method')) {
                $table->string('payment_method', 50)->nullable()->after('shipper_accepted_at');
            }

            if (!Schema::hasColumn('payment_operations', 'payment_reference')) {
                $table->string('payment_reference', 120)->nullable()->after('payment_method');
            }

            if (!Schema::hasColumn('payment_operations', 'payment_proof_path')) {
                $table->string('payment_proof_path')->nullable()->after('payment_reference');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payment_operations', function (Blueprint $table) {
            foreach (['payment_proof_path', 'payment_reference', 'payment_method', 'paid_at', 'validated_at'] as $column) {
                if (Schema::hasColumn('payment_operations', $column)) {
                    $table->dropColumn($column);
                }
            }

            if (Schema::hasColumn('payment_operations', 'validated_by')) {
                $table->dropConstrainedForeignId('validated_by');
            }
        });
    }
};
