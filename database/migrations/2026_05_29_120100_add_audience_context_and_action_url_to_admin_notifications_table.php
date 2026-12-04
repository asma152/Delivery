<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('admin_notifications', 'audience_role')) {
                $table->string('audience_role', 40)->nullable()->after('actor_id');
            }

            if (!Schema::hasColumn('admin_notifications', 'audience_user_id')) {
                $table->foreignId('audience_user_id')->nullable()->after('audience_role')->constrained('users')->nullOnDelete();
            }

            if (!Schema::hasColumn('admin_notifications', 'action_url')) {
                $table->string('action_url')->nullable()->after('icon');
            }

            if (!Schema::hasColumn('admin_notifications', 'context')) {
                $table->json('context')->nullable()->after('action_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('admin_notifications', function (Blueprint $table) {
            if (Schema::hasColumn('admin_notifications', 'audience_user_id')) {
                $table->dropConstrainedForeignId('audience_user_id');
            }

            $columns = array_values(array_filter([
                'audience_role',
                'action_url',
                'context',
            ], fn (string $column) => Schema::hasColumn('admin_notifications', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
