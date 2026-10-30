<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_oauth_providers', function (Blueprint $table) {
            $table->date('client_secret_expires_at')->nullable()->after('client_secret');
            $table->timestamp('expiry_reminder_sent_at')->nullable()->after('client_secret_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('email_oauth_providers', function (Blueprint $table) {
            $table->dropColumn(['client_secret_expires_at', 'expiry_reminder_sent_at']);
        });
    }
};
