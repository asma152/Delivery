<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'api_key')) {
                $table->string('api_key', 80)->nullable()->unique()->after('email');
            }
            if (!Schema::hasColumn('users', 'api_enabled')) {
                $table->boolean('api_enabled')->default(true)->after('api_key');
            }
            if (!Schema::hasColumn('users', 'api_key_generated_at')) {
                $table->timestamp('api_key_generated_at')->nullable()->after('api_enabled');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['api_key_generated_at', 'api_enabled', 'api_key'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
