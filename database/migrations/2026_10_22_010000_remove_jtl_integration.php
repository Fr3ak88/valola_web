<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tenantColumns = array_values(array_filter([
            'jtl_api_key',
            'jtl_api_host',
            'jtl_api_tenant',
            'jtl_api_token',
            'jtl_api_refresh_token',
            'jtl_api_token_expires_at',
            'jtl_tenant_id',
            'jtl_host',
            'jtl_port',
            'jtl_database',
            'jtl_username',
            'jtl_password',
            'jtl_cloud_client_id',
            'jtl_cloud_client_secret',
            'jtl_cloud_tenant_id',
        ], fn (string $column): bool => Schema::hasColumn('tenants', $column)));

        if ($tenantColumns !== []) {
            Schema::table('tenants', function (Blueprint $table) use ($tenantColumns): void {
                $table->dropColumn($tenantColumns);
            });
        }

        $userColumns = array_values(array_filter(
            ['jtl_host', 'jtl_port', 'jtl_database', 'jtl_username', 'jtl_password'],
            fn (string $column): bool => Schema::hasTable('users') && Schema::hasColumn('users', $column),
        ));

        if ($userColumns !== []) {
            Schema::table('users', function (Blueprint $table) use ($userColumns): void {
                $table->dropColumn($userColumns);
            });
        }
    }

    public function down(): void
    {
    }
};
