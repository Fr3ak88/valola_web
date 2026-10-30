<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('jtl_host')->nullable()->after('jtl_tenant_id');
            $table->string('jtl_port')->nullable()->after('jtl_host');
            $table->string('jtl_database')->nullable()->after('jtl_port');
            $table->string('jtl_username')->nullable()->after('jtl_database');
            $table->text('jtl_password')->nullable()->after('jtl_username');
            $table->string('jtl_cloud_client_id')->nullable()->after('jtl_password');
            $table->text('jtl_cloud_client_secret')->nullable()->after('jtl_cloud_client_id');
            $table->string('jtl_cloud_tenant_id')->nullable()->after('jtl_cloud_client_secret');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'jtl_host', 'jtl_port', 'jtl_database', 'jtl_username', 'jtl_password',
                'jtl_cloud_client_id', 'jtl_cloud_client_secret', 'jtl_cloud_tenant_id',
            ]);
        });
    }
};
