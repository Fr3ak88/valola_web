<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'storlogix_products',
            'storlogix_orders',
            'storlogix_order_items',
            'storlogix_shipments',
            'storlogix_returns',
            'storlogix_sync_logs',
            'storlogix_parcels',
            'storlogix_stock_movements',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $tableBlueprint) use ($table) {
                    $tableBlueprint->foreignId('tenant_id')->after('id')->constrained('tenants')->cascadeOnDelete();
                    $tableBlueprint->index('tenant_id');
                });
            }
        }
    }

    public function down(): void
    {
        $tables = [
            'storlogix_products',
            'storlogix_orders',
            'storlogix_order_items',
            'storlogix_shipments',
            'storlogix_returns',
            'storlogix_sync_logs',
            'storlogix_parcels',
            'storlogix_stock_movements',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $tableBlueprint) {
                    $tableBlueprint->dropForeign(['tenant_id']);
                    $tableBlueprint->dropColumn('tenant_id');
                });
            }
        }
    }
};
