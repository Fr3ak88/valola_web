<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fba_inbound_splits', function (Blueprint $table) {
            $table->string('shipment_confirmation_id')->nullable()->after('amazon_shipment_id');
        });
    }

    public function down(): void
    {
        Schema::table('fba_inbound_splits', function (Blueprint $table) {
            $table->dropColumn('shipment_confirmation_id');
        });
    }
};
