<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (!Schema::hasColumn('tenants', 'smtp_host')) {
                $table->string('smtp_host')->nullable();
                $table->integer('smtp_port')->default(587);
                $table->string('smtp_username')->nullable();
                $table->string('smtp_password')->nullable();
                $table->string('smtp_encryption')->default('tls');
                $table->string('smtp_from_address')->nullable();
                $table->string('smtp_from_name')->nullable();
            }

            if (!Schema::hasColumn('tenants', 'support_smtp_host')) {
                $table->string('support_smtp_host')->nullable();
                $table->integer('support_smtp_port')->default(587);
                $table->string('support_smtp_username')->nullable();
                $table->string('support_smtp_password')->nullable();
                $table->string('support_smtp_encryption')->default('tls');
                $table->string('support_smtp_from_address')->nullable();
                $table->string('support_smtp_from_name')->nullable();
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
