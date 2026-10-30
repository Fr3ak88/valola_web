<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('wms_products') && Schema::hasColumn('wms_products', 'jtl_id')) {
            Schema::table('wms_products', function (Blueprint $table): void {
                $table->dropColumn('jtl_id');
            });
        }

        if (Schema::hasTable('wms_orders') && Schema::hasColumn('wms_orders', 'jtl_order_id')) {
            Schema::table('wms_orders', function (Blueprint $table): void {
                $table->dropColumn('jtl_order_id');
            });
        }

        $hasUserModules = Schema::hasTable('users') && Schema::hasColumn('users', 'modules');
        $hasDashboardWidgets = Schema::hasTable('users') && Schema::hasColumn('users', 'dashboard_widgets');

        if ($hasUserModules || $hasDashboardWidgets) {
            DB::table('users')->orderBy('id')->each(function (object $user) use ($hasUserModules, $hasDashboardWidgets): void {
                $attributes = [];

                if ($hasUserModules) {
                    $modules = array_values(array_filter(
                        json_decode($user->modules ?: '[]', true, flags: JSON_THROW_ON_ERROR),
                        fn (string $module): bool => ! in_array($module, ['fba', 'storlogix', 'supply'], true),
                    ));
                    $attributes['modules'] = json_encode($modules, JSON_THROW_ON_ERROR);
                }

                if ($hasDashboardWidgets) {
                    $widgets = array_values(array_filter(
                        json_decode($user->dashboard_widgets ?: '[]', true, flags: JSON_THROW_ON_ERROR),
                        fn (string $widget): bool => ! in_array($widget, ['fba_shipments', 'supply'], true),
                    ));
                    $attributes['dashboard_widgets'] = json_encode($widgets, JSON_THROW_ON_ERROR);
                }

                DB::table('users')->where('id', $user->id)->update($attributes);
            });
        }

        foreach ([
            'fba_shipment_transportation_options', 'fba_shipment_pallets', 'fba_shipment_cartons',
            'fba_inbound_splits', 'fba_shipment_items', 'inventory_sync_logs', 'fba_shipments',
            'amazon_accounts', 'storlogix_parcels', 'storlogix_stock_movements', 'storlogix_sync_logs',
            'storlogix_returns', 'storlogix_shipments', 'storlogix_order_items', 'storlogix_orders',
            'storlogix_products', 'supply_purchase_orders', 'supply_shipments',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
    }
};
