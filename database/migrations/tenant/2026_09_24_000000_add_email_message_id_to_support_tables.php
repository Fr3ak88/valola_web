<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->string('email_message_id')->nullable()->unique()->after('priority');
        });

        Schema::table('support_messages', function (Blueprint $table) {
            $table->string('email_message_id')->nullable()->unique()->after('attachments');
        });
    }

    public function down(): void
    {
        Schema::table('support_messages', function (Blueprint $table) {
            $table->dropUnique(['email_message_id']);
            $table->dropColumn('email_message_id');
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropUnique(['email_message_id']);
            $table->dropColumn('email_message_id');
        });
    }
};
