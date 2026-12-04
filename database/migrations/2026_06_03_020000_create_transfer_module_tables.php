<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_manifests', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable()->unique();
            $table->string('manifest_type', 30)->default('delivery');
            $table->foreignId('origin_depot_id')->nullable()->constrained('depots')->nullOnDelete();
            $table->foreignId('destination_depot_id')->nullable()->constrained('depots')->nullOnDelete();
            $table->string('destination_name');
            $table->string('status', 30)->default('planned');
            $table->date('manifest_date');
            $table->unsignedInteger('target_parcels')->default(0);
            $table->unsignedInteger('total_parcels')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['manifest_type', 'status']);
            $table->index(['origin_depot_id', 'destination_depot_id']);
        });

        Schema::create('order_transfer_manifest', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_manifest_id')->constrained('transfer_manifests')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('scanned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scanned_at')->nullable();
            $table->string('status', 30)->default('scanned');
            $table->timestamps();
            $table->unique(['transfer_manifest_id', 'order_id'], 'transfer_manifest_order_unique');
        });

        Schema::create('transfer_scan_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable()->unique();
            $table->foreignId('transfer_manifest_id')->constrained('transfer_manifests')->cascadeOnDelete();
            $table->foreignId('origin_depot_id')->nullable()->constrained('depots')->nullOnDelete();
            $table->foreignId('destination_depot_id')->nullable()->constrained('depots')->nullOnDelete();
            $table->string('destination_name');
            $table->string('status', 30)->default('open');
            $table->unsignedInteger('target_parcels')->default(0);
            $table->unsignedInteger('scanned_parcels')->default(0);
            $table->unsignedInteger('error_count')->default(0);
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'destination_name']);
        });

        Schema::create('transfer_scan_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_scan_session_id')->constrained('transfer_scan_sessions')->cascadeOnDelete();
            $table->foreignId('transfer_manifest_id')->constrained('transfer_manifests')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('scanned_value');
            $table->string('result', 20);
            $table->string('error_reason')->nullable();
            $table->string('actual_destination')->nullable();
            $table->foreignId('scanned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scanned_at')->nullable();
            $table->timestamps();
            $table->index(['result', 'scanned_at']);
        });

        Schema::create('transfer_loadings', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable()->unique();
            $table->foreignId('transfer_manifest_id')->unique()->constrained('transfer_manifests')->cascadeOnDelete();
            $table->foreignId('source_depot_id')->nullable()->constrained('depots')->nullOnDelete();
            $table->foreignId('destination_depot_id')->nullable()->constrained('depots')->nullOnDelete();
            $table->string('destination_name');
            $table->string('driver_name');
            $table->string('driver_cin', 50);
            $table->string('truck_registration', 80);
            $table->date('departure_date');
            $table->string('status', 30)->default('loading');
            $table->unsignedInteger('total_loaded')->default(0);
            $table->unsignedInteger('total_unloaded')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('status_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('departed_at')->nullable();
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'departure_date']);
        });

        Schema::create('transfer_loading_order', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_loading_id')->constrained('transfer_loadings')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('loaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('loaded_at')->nullable();
            $table->foreignId('unloaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('unloaded_at')->nullable();
            $table->string('status', 30)->default('loaded');
            $table->timestamps();
            $table->unique(['transfer_loading_id', 'order_id'], 'transfer_loading_order_unique');
        });

        Schema::create('transfer_unload_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_loading_id')->constrained('transfer_loadings')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('scanned_value');
            $table->string('result', 20);
            $table->string('note')->nullable();
            $table->foreignId('scanned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scanned_at')->nullable();
            $table->timestamps();
            $table->index(['result', 'scanned_at']);
        });

        Schema::create('transfer_discrepancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('transfer_manifest_id')->nullable()->constrained('transfer_manifests')->nullOnDelete();
            $table->foreignId('transfer_loading_id')->nullable()->constrained('transfer_loadings')->nullOnDelete();
            $table->foreignId('transfer_scan_session_id')->nullable()->constrained('transfer_scan_sessions')->nullOnDelete();
            $table->foreignId('transfer_scan_event_id')->nullable()->constrained('transfer_scan_events')->nullOnDelete();
            $table->string('discrepancy_type', 30);
            $table->string('voyage_number')->nullable();
            $table->string('driver_name')->nullable();
            $table->string('last_position')->nullable();
            $table->string('investigation_status', 30)->default('investigating');
            $table->text('notes')->nullable();
            $table->timestamp('detected_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['discrepancy_type', 'investigation_status'], 'transfer_disc_type_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_discrepancies');
        Schema::dropIfExists('transfer_unload_events');
        Schema::dropIfExists('transfer_loading_order');
        Schema::dropIfExists('transfer_loadings');
        Schema::dropIfExists('transfer_scan_events');
        Schema::dropIfExists('transfer_scan_sessions');
        Schema::dropIfExists('order_transfer_manifest');
        Schema::dropIfExists('transfer_manifests');
    }
};
