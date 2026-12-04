<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_operations', function (Blueprint $table) {
            $table->id();
            $table->string('status')->default('closed')->index();
            $table->foreignId('shipper_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('shipper_name')->nullable();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('orders_count')->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('delivery_fees', 12, 2)->default(0);
            $table->decimal('return_fees', 12, 2)->default(0);
            $table->decimal('source_withholding', 12, 2)->default(0);
            $table->decimal('shipper_payment', 12, 2)->default(0);
            $table->json('summary')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('order_payment_operation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_operation_id')->constrained('payment_operations')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('return_fee', 12, 2)->default(0);
            $table->decimal('source_withholding', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['payment_operation_id', 'order_id'], 'payment_operation_order_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_payment_operation');
        Schema::dropIfExists('payment_operations');
    }
};