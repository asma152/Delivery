<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hr_leave_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('hr_leave_requests', 'half_day')) {
                $table->boolean('half_day')->default(false)->after('end_date');
            }

            if (!Schema::hasColumn('hr_leave_requests', 'coefficient')) {
                $table->decimal('coefficient', 5, 2)->default(1.75)->after('days_count');
            }

            if (!Schema::hasColumn('hr_leave_requests', 'working_days_count')) {
                $table->decimal('working_days_count', 8, 2)->default(0)->after('coefficient');
            }

            if (!Schema::hasColumn('hr_leave_requests', 'deducted_days_count')) {
                $table->decimal('deducted_days_count', 8, 2)->default(0)->after('working_days_count');
            }

            if (!Schema::hasColumn('hr_leave_requests', 'replacement_user_id')) {
                $table->foreignId('replacement_user_id')
                    ->nullable()
                    ->after('created_by')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('hr_leave_requests', 'attachment_path')) {
                $table->string('attachment_path')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hr_leave_requests', function (Blueprint $table) {
            if (Schema::hasColumn('hr_leave_requests', 'replacement_user_id')) {
                $table->dropConstrainedForeignId('replacement_user_id');
            }

            foreach ([
                'half_day',
                'coefficient',
                'working_days_count',
                'deducted_days_count',
                'attachment_path',
            ] as $column) {
                if (Schema::hasColumn('hr_leave_requests', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};