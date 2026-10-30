<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fba_shipment_transportation_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fba_shipment_id')->constrained()->cascadeOnDelete();
            $table->string('amazon_shipment_id');
            $table->string('transportation_option_id');
            $table->string('carrier_name')->nullable();
            $table->string('carrier_id')->nullable();
            $table->string('shipment_type')->nullable(); // PCP oder NON_PCP
            $table->string('shipping_mode')->nullable(); // GROUND_SMALL_PARCEL, LTL, etc.
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->unique(['fba_shipment_id', 'amazon_shipment_id', 'transportation_option_id'], 'uniq_ship_trans_opt');
            $table->index('amazon_shipment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fba_shipment_transportation_options');
    }
};
