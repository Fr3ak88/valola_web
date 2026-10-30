<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fba_shipment_cartons', function (Blueprint $table) {
            $table->string('amazon_box_id')->nullable()->after('carton_id');
        });
    }

    public function down(): void
    {
        Schema::table('fba_shipment_cartons', function (Blueprint $table) {
            $table->dropColumn('amazon_box_id');
        });
    }
};
