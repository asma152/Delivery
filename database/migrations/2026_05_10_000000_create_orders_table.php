<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
            $table->string('city');
            $table->string('payment_status')->default('Non payé');
            $table->decimal('total', 10, 2)->default(0);
            $table->string('order_status')->default('En attente');
            $table->string('sender')->nullable();
            $table->unsignedTinyInteger('items_count')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
