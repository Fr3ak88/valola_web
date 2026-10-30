<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_storage_add_ons', function (Blueprint $table) {
            $table->unsignedBigInteger('email_client_account_id')->nullable()->after('tenant_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('email_storage_add_ons', function (Blueprint $table) {
            $table->dropIndex(['email_client_account_id']);
            $table->dropColumn('email_client_account_id');
        });
    }
};
