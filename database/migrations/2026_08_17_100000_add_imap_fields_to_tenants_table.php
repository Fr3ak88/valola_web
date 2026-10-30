<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('imap_host')->nullable();
            $table->integer('imap_port')->default(993);
            $table->string('imap_username')->nullable();
            $table->string('imap_password')->nullable();
            $table->string('imap_encryption')->default('ssl');
            $table->string('imap_folder')->default('INBOX');
            $table->boolean('imap_active')->default(false);
            $table->timestamp('imap_last_check')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'imap_host', 'imap_port', 'imap_username', 'imap_password',
                'imap_encryption', 'imap_folder', 'imap_active', 'imap_last_check',
            ]);
        });
    }
};
