<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fba_shipment_transportation_options', function (Blueprint $table) {
            if (! Schema::hasColumn('fba_shipment_transportation_options', 'purchased_at')) {
                $table->timestamp('purchased_at')->nullable()->after('confirmed_at');
            }
            if (! Schema::hasColumn('fba_shipment_transportation_options', 'purchase_status')) {
                $table->string('purchase_status')->nullable()->after('purchased_at');
            }
            if (! Schema::hasColumn('fba_shipment_transportation_options', 'purchase_operation_id')) {
                $table->string('purchase_operation_id')->nullable()->after('purchase_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fba_shipment_transportation_options', function (Blueprint $table) {
            $table->dropColumn(['purchased_at', 'purchase_status', 'purchase_operation_id']);
        });
    }
};
