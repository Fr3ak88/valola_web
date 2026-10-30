<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_client_storage', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('used_bytes')->default(0);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('email_client_messages', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);
            $table->string('provider_message_id');
            $table->string('thread_id')->nullable();
            $table->string('folder_id')->nullable();
            $table->string('folder_name')->nullable();
            $table->string('from_address')->nullable();
            $table->string('from_name')->nullable();
            $table->text('to_addresses')->nullable();
            $table->string('subject')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('mime_path');
            $table->timestamps();

            $table->unique(['provider', 'provider_message_id']);
            $table->index(['folder_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_client_messages');
        Schema::dropIfExists('email_client_storage');
    }
};
