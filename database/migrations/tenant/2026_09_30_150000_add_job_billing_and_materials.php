<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('tenant_id')->constrained()->nullOnDelete();
            $table->foreignId('source_order_position_id')->nullable()->after('order_id')->constrained('order_positions')->nullOnDelete();
            $table->foreignId('billing_invoice_id')->nullable()->after('invoice_id')->constrained('invoices')->nullOnDelete();
            $table->timestamp('billed_at')->nullable();
            $table->string('billing_cycle_key')->nullable();
            $table->decimal('billable_quantity', 10, 2)->nullable();
            $table->decimal('hourly_rate', 12, 2)->nullable();
            $table->decimal('kilometer_rate', 12, 2)->nullable();
            $table->decimal('billing_tax_rate', 5, 2)->nullable();
            $table->decimal('billing_discount', 5, 2)->nullable();
            $table->unique(['source_order_position_id', 'billing_cycle_key'], 'maintenance_requests_position_cycle_unique');
            $table->index(['status', 'billing_invoice_id']);
        });

        Schema::table('field_service_jobs', function (Blueprint $table) {
            $table->foreignId('source_order_position_id')->nullable()->after('order_id')->constrained('order_positions')->nullOnDelete();
            $table->foreignId('billing_invoice_id')->nullable()->after('invoice_id')->constrained('invoices')->nullOnDelete();
            $table->timestamp('billed_at')->nullable();
            $table->string('billing_cycle_key')->nullable();
            $table->decimal('billable_quantity', 10, 2)->nullable();
            $table->decimal('hourly_rate', 12, 2)->nullable();
            $table->decimal('kilometer_rate', 12, 2)->nullable();
            $table->decimal('billing_tax_rate', 5, 2)->nullable();
            $table->decimal('billing_discount', 5, 2)->nullable();
            $table->unique(['source_order_position_id', 'billing_cycle_key'], 'field_service_jobs_position_cycle_unique');
            $table->index(['status', 'billing_invoice_id']);
        });

        Schema::create('service_job_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_request_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('field_service_job_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('description');
            $table->decimal('quantity', 10, 2);
            $table->string('unit', 10)->default('stk');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('tax_rate', 5, 2)->default(19);
            $table->decimal('discount', 5, 2)->default(0);
            $table->timestamps();
            $table->index('maintenance_request_id');
            $table->index('field_service_job_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_job_materials');
        Schema::table('field_service_jobs', function (Blueprint $table) {
            $table->dropUnique('field_service_jobs_position_cycle_unique');
            $table->dropIndex(['status', 'billing_invoice_id']);
            $table->dropForeign(['source_order_position_id', 'billing_invoice_id']);
            $table->dropColumn(['source_order_position_id', 'billing_invoice_id', 'billed_at', 'billing_cycle_key', 'billable_quantity', 'hourly_rate', 'kilometer_rate', 'billing_tax_rate', 'billing_discount']);
        });
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->dropUnique('maintenance_requests_position_cycle_unique');
            $table->dropIndex(['status', 'billing_invoice_id']);
            $table->dropForeign(['customer_id', 'source_order_position_id', 'billing_invoice_id']);
            $table->dropColumn(['customer_id', 'source_order_position_id', 'billing_invoice_id', 'billed_at', 'billing_cycle_key', 'billable_quantity', 'hourly_rate', 'kilometer_rate', 'billing_tax_rate', 'billing_discount']);
        });
    }
};
