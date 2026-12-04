<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('depot_id')->constrained('depots')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('status', 40)->default('present');
            $table->string('workflow_status', 40)->default('draft');
            $table->string('scheduled_start_at', 10)->nullable();
            $table->string('check_in_at', 10)->nullable();
            $table->string('check_out_at', 10)->nullable();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_to_rh_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'attendance_date']);
            $table->index(['depot_id', 'attendance_date']);
            $table->index(['workflow_status', 'attendance_date']);
            $table->index(['status', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_attendance_records');
    }
};
