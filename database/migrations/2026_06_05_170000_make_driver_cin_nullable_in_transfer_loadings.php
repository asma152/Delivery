<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_loadings', function (Blueprint $table) {
            $table->string('driver_cin', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('transfer_loadings', function (Blueprint $table) {
            $table->string('driver_cin', 50)->nullable(false)->change();
        });
    }
};
