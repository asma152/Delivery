<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->default('IZO Delivery');
            $table->string('support_phone')->nullable();
            $table->string('support_email')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('label_title')->default('BON DE LIVRAISON');
            $table->string('label_footer')->default('IZO Delivery - Document logistique genere depuis la plateforme admin.');
            $table->json('integration_trigger_cities')->nullable();
            $table->json('integration_default_send_statuses')->nullable();
            $table->json('integration_default_send_payment_statuses')->nullable();
            $table->json('integration_default_receive_statuses')->nullable();
            $table->json('integration_default_payment_statuses')->nullable();
            $table->boolean('integration_requires_barcode')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
    }
};
