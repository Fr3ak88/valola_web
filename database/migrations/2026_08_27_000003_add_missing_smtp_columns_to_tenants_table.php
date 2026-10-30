<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $columns = [
                'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password',
                'smtp_encryption', 'smtp_from_address', 'smtp_from_name',
                'support_smtp_host', 'support_smtp_port', 'support_smtp_username',
                'support_smtp_password', 'support_smtp_encryption',
                'support_smtp_from_address', 'support_smtp_from_name',
            ];

            foreach ($columns as $column) {
                if (!Schema::hasColumn('tenants', $column)) {
                    match ($column) {
                        'smtp_port', 'support_smtp_port' => $table->integer($column)->default(587),
                        default => $table->string($column)->nullable(),
                    };
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password',
                'smtp_encryption', 'smtp_from_address', 'smtp_from_name',
                'support_smtp_host', 'support_smtp_port', 'support_smtp_username',
                'support_smtp_password', 'support_smtp_encryption',
                'support_smtp_from_address', 'support_smtp_from_name',
            ]);
        });
    }
};
