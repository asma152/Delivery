<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_return_operation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_operation_id')->constrained('return_operations')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['return_operation_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_return_operation');
    }
};
