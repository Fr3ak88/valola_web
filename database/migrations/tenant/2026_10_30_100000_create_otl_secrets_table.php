<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otl_secrets', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 16);
            $table->string('token', 40)->unique();
            // Users are stored centrally, so this must not be a tenant-database foreign key.
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('label', 120)->nullable();
            $table->text('guest_message')->nullable();
            $table->mediumText('payload')->nullable();
            $table->unsignedBigInteger('bytes')->default(0);
            $table->char('auth_hash', 64)->nullable();
            $table->string('public_key', 200)->nullable();
            $table->boolean('has_password')->default(false);
            $table->boolean('notify')->default(true);
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('expires_at')->index();
            $table->unsignedInteger('valid_minutes')->nullable();
            $table->timestamp('upload_completed_at')->nullable();
            $table->timestamp('upload_started_at')->nullable();
            $table->char('upload_token_hash', 64)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->char('download_token_hash', 64)->nullable();
            $table->timestamp('download_until')->nullable();
            $table->timestamp('destroyed_at')->nullable()->index();
            $table->string('destroyed_reason', 32)->nullable();
            $table->timestamps();

            $table->index(['kind', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otl_secrets');
    }
};
