<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('email_client_settings', 'oauth_email')) {
            Schema::table('email_client_settings', function (Blueprint $table) {
                $table->string('oauth_email')->nullable()->after('microsoft_oauth_refresh_token');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('email_client_settings', 'oauth_email')) {
            Schema::table('email_client_settings', function (Blueprint $table) {
                $table->dropColumn('oauth_email');
            });
        }
    }
};
