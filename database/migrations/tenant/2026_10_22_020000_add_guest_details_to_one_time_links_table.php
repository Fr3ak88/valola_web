<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('one_time_links', function (Blueprint $table): void {
            $table->string('guest_name')->nullable()->after('category');
            $table->string('guest_email')->nullable()->after('guest_name');
            $table->timestamp('sent_at')->nullable()->after('expires_at');
            $table->timestamp('revoked_at')->nullable()->after('used_at');
            $table->index(['guest_email', 'used_at']);
        });
    }

    public function down(): void
    {
        Schema::table('one_time_links', function (Blueprint $table): void {
            $table->dropIndex(['guest_email', 'used_at']);
            $table->dropColumn(['guest_name', 'guest_email', 'sent_at', 'revoked_at']);
        });
    }
};
