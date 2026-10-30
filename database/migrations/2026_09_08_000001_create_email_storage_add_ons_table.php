<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_storage_add_ons', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->unsignedInteger('gigabytes');
            $table->string('status', 20)->default('pending');
            $table->string('mollie_customer_id')->nullable();
            $table->string('mollie_payment_id')->nullable()->unique();
            $table->string('mollie_subscription_id')->nullable()->unique();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_storage_add_ons');
    }
};
