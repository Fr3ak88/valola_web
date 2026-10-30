<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('supply_shipments')) {
            Schema::create('supply_shipments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->string('reference');
                $table->string('freight_number')->nullable();
                $table->date('expected_delivery_date')->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'reference']);
            });
        }

        if (!Schema::hasTable('supply_purchase_orders')) {
            Schema::create('supply_purchase_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('supply_shipment_id')->nullable()->constrained()->nullOnDelete();
                $table->string('jtl_id');
                $table->string('order_number');
                $table->string('supplier_name')->nullable();
                $table->string('status')->nullable();
                $table->date('expected_delivery_date')->nullable();
                $table->timestamp('ordered_at')->nullable();
                $table->json('jtl_data')->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'jtl_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('supply_purchase_orders');
        Schema::dropIfExists('supply_shipments');
    }
};
