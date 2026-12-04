<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_histories', function (Blueprint $table) {
            $table->text('title')->change();        // VARCHAR(255) → TEXT
            $table->text('description')->nullable()->change(); // au cas où
        });
    }

    public function down(): void
    {
        Schema::table('order_histories', function (Blueprint $table) {
            $table->string('title', 255)->change();
        });
    }
};
