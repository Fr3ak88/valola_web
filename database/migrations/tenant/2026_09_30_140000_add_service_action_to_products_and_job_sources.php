<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('service_action')->nullable()->after('product_type');
        });

        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->after('tenant_id')->constrained('orders')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->after('order_id')->constrained('invoices')->nullOnDelete();
            $table->foreignId('source_product_id')->nullable()->after('maintenance_asset_id')->constrained('products')->nullOnDelete();
            $table->unique(['invoice_id', 'source_product_id'], 'maintenance_requests_invoice_product_unique');
        });

        Schema::table('field_service_jobs', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->after('tenant_id')->constrained('orders')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->after('order_id')->constrained('invoices')->nullOnDelete();
            $table->foreignId('source_product_id')->nullable()->after('customer_id')->constrained('products')->nullOnDelete();
            $table->unique(['invoice_id', 'source_product_id'], 'field_service_jobs_invoice_product_unique');
        });
    }

    public function down(): void
    {
        Schema::table('field_service_jobs', function (Blueprint $table) {
            $table->dropUnique('field_service_jobs_invoice_product_unique');
            $table->dropForeign(['order_id', 'invoice_id', 'source_product_id']);
            $table->dropColumn(['order_id', 'invoice_id', 'source_product_id']);
        });
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->dropUnique('maintenance_requests_invoice_product_unique');
            $table->dropForeign(['order_id', 'invoice_id', 'source_product_id']);
            $table->dropColumn(['order_id', 'invoice_id', 'source_product_id']);
        });
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('service_action'));
    }
};
