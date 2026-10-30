<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fba_shipment_transportation_options', function (Blueprint $table) {
            if (! Schema::hasColumn('fba_shipment_transportation_options', 'shipping_solution')) {
                $table->string('shipping_solution')->nullable()->after('shipping_mode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fba_shipment_transportation_options', function (Blueprint $table) {
            $table->dropColumn('shipping_solution');
        });
    }
};
