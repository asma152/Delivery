<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integrations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('short_name', 20)->unique();
            $table->string('type', 40)->index();
            $table->string('logo_path')->nullable();
            $table->string('status')->default('active')->index();
            $table->decimal('delivery_rate', 10, 2)->default(0);
            $table->decimal('return_rate', 10, 2)->default(0);
            $table->json('trigger_cities')->nullable();
            $table->json('send_allowed_statuses')->nullable();
            $table->json('send_allowed_payment_statuses')->nullable();
            $table->json('receive_allowed_statuses')->nullable();
            $table->json('payment_allowed_statuses')->nullable();
            $table->boolean('requires_barcode')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('depot_integration', function (Blueprint $table) {
            $table->id();
            $table->foreignId('depot_id')->constrained('depots')->cascadeOnDelete();
            $table->foreignId('integration_id')->constrained('integrations')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['depot_id', 'integration_id']);
        });

        Schema::create('integration_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('integration_id')->constrained('integrations')->cascadeOnDelete();
            $table->string('type', 30)->index();
            $table->string('status')->default('open')->index();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('orders_count')->default(0);
            $table->unsignedInteger('paid_count')->default(0);
            $table->unsignedInteger('delivered_count')->default(0);
            $table->unsignedInteger('returned_count')->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->json('summary')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('integration_operation_order', function (Blueprint $table) {
            $table->id();
            $table->foreignId('integration_operation_id')->constrained('integration_operations')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('stage_status')->nullable();
            $table->foreignId('scanned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scanned_at')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['integration_operation_id', 'order_id'], 'int_op_order_unique');
        });

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'integration_id')) {
                $table->foreignId('integration_id')
                    ->nullable()
                    ->after('shipper_id')
                    ->constrained('integrations')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('orders', 'integration_sent_at')) {
                $table->timestamp('integration_sent_at')->nullable()->after('integration_barcode');
            }

            if (!Schema::hasColumn('orders', 'integration_received_at')) {
                $table->timestamp('integration_received_at')->nullable()->after('integration_sent_at');
            }

            if (!Schema::hasColumn('orders', 'integration_payment_confirmed_at')) {
                $table->timestamp('integration_payment_confirmed_at')->nullable()->after('integration_received_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach ([
                'integration_payment_confirmed_at',
                'integration_received_at',
                'integration_sent_at',
            ] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }

            if (Schema::hasColumn('orders', 'integration_id')) {
                $table->dropConstrainedForeignId('integration_id');
            }
        });

        Schema::dropIfExists('integration_operation_order');
        Schema::dropIfExists('integration_operations');
        Schema::dropIfExists('depot_integration');
        Schema::dropIfExists('integrations');
    }
};
