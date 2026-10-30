<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('email_client_settings', 'account_name')) {
            Schema::table('email_client_settings', function (Blueprint $table) {
                $table->string('account_name')->nullable()->after('id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('email_client_settings', 'account_name')) {
            Schema::table('email_client_settings', function (Blueprint $table) {
                $table->dropColumn('account_name');
            });
        }
    }
};
