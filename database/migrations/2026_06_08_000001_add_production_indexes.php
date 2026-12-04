<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Version MySQL-safe :
 * - vérifie table
 * - vérifie colonne
 * - vérifie index déjà existant
 */
return new class extends Migration
{
    private function indexExists(string $table, string $index): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }

    private function addIndexIfPossible(string $table, string|array $columns, string $index): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ((array) $columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return;
            }
        }

        if ($this->indexExists($table, $index)) {
            return;
        }

        $cols = collect((array) $columns)
            ->map(fn ($c) => "`{$c}`")
            ->implode(', ');

        DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$index}` ({$cols})");
    }

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $this->addIndexIfPossible('admin_notifications', 'is_read', 'admin_notifications_is_read_index');
        $this->addIndexIfPossible('admin_notifications', 'created_at', 'admin_notifications_created_at_index');
        $this->addIndexIfPossible('admin_notifications', 'user_id', 'admin_notifications_user_id_index');

        $this->addIndexIfPossible('orders', 'order_status', 'orders_order_status_index');
        $this->addIndexIfPossible('orders', 'current_depot', 'orders_current_depot_index');
        $this->addIndexIfPossible('orders', 'city', 'orders_city_index');
        $this->addIndexIfPossible('orders', 'external_barcode', 'orders_external_barcode_index');
        $this->addIndexIfPossible('orders', 'integration_barcode', 'orders_integration_barcode_index');

        $this->addIndexIfPossible('transfer_manifests', 'number', 'transfer_manifests_number_index');
        $this->addIndexIfPossible('transfer_manifests', 'status', 'transfer_manifests_status_index');
        $this->addIndexIfPossible('transfer_manifests', ['destination_name', 'status'], 'transfer_manifests_dest_status_index');

        $this->addIndexIfPossible('transfer_loadings', 'number', 'transfer_loadings_number_index');
        $this->addIndexIfPossible('transfer_loadings', 'status', 'transfer_loadings_status_index');
        $this->addIndexIfPossible('transfer_loadings', ['destination_name', 'status'], 'transfer_loadings_dest_status_index');
    }

    public function down(): void
    {
        // Index optionnels de performance : rollback volontairement vide.
    }
};
