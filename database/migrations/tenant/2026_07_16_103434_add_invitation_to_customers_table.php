<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'invite_token')) {
                $table->string('invite_token')->nullable()->unique()->after('tenant_id');
            }
            if (! Schema::hasColumn('customers', 'invite_expires_at')) {
                $table->timestamp('invite_expires_at')->nullable()->after('invite_token');
            }
            if (! Schema::hasColumn('customers', 'invite_accepted')) {
                $table->boolean('invite_accepted')->default(false)->after('invite_expires_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['invite_token', 'invite_expires_at', 'invite_accepted']);
        });
    }
};