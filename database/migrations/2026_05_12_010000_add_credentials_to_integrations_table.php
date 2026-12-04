<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integrations', function (Blueprint $table) {
            if (!Schema::hasColumn('integrations', 'auth_username')) {
                $table->string('auth_username', 120)->nullable()->after('status');
            }

            if (!Schema::hasColumn('integrations', 'auth_password')) {
                $table->text('auth_password')->nullable()->after('auth_username');
            }
        });
    }

    public function down(): void
    {
        Schema::table('integrations', function (Blueprint $table) {
            foreach (['auth_password', 'auth_username'] as $column) {
                if (Schema::hasColumn('integrations', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
