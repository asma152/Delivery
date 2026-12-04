<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_runsheet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('runsheet_id')->constrained('runsheets')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['runsheet_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_runsheet');
    }
};
