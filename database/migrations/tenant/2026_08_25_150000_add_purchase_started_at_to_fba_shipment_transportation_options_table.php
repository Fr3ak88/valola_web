<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fba_shipment_transportation_options', function (Blueprint $table) {
            if (! Schema::hasColumn('fba_shipment_transportation_options', 'purchase_started_at')) {
                $table->timestamp('purchase_started_at')->nullable()->after('purchase_operation_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fba_shipment_transportation_options', function (Blueprint $table) {
            $table->dropColumn('purchase_started_at');
        });
    }
};
