<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('depot_cash_registers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('depot_id')->nullable()->index();
            $table->date('register_date')->index();
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->decimal('total_expected', 12, 2)->default(0);
            $table->decimal('total_received', 12, 2)->default(0);
            $table->decimal('total_missing', 12, 2)->default(0);
            $table->unsignedBigInteger('opened_by')->nullable();
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['depot_id', 'register_date']);
        });

        Schema::create('depot_cash_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cash_register_id')->index();
            $table->unsignedBigInteger('driver_id')->index();
            $table->integer('parcels_count')->default(0);
            $table->decimal('expected_amount', 12, 2)->default(0);
            $table->decimal('received_amount', 12, 2)->nullable();
            $table->decimal('difference', 12, 2)->default(0);
            $table->enum('status', ['pending', 'complete', 'missing'])->default('pending');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('depot_cash_entries');
        Schema::dropIfExists('depot_cash_registers');
    }
};
