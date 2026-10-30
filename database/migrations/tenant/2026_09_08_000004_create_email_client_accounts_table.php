<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('email_client_accounts')) {
            Schema::create('email_client_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('account_name');
                $table->string('type', 10);
                $table->string('imap_host')->nullable();
                $table->unsignedSmallInteger('imap_port')->nullable();
                $table->string('imap_username')->nullable();
                $table->text('imap_password')->nullable();
                $table->string('imap_encryption', 10)->nullable();
                $table->string('imap_folder')->nullable();
                $table->string('smtp_host')->nullable();
                $table->unsignedSmallInteger('smtp_port')->nullable();
                $table->string('smtp_username')->nullable();
                $table->text('smtp_password')->nullable();
                $table->string('smtp_encryption', 10)->nullable();
                $table->string('smtp_from_address')->nullable();
                $table->string('smtp_from_name')->nullable();
                $table->string('oauth_provider', 20)->nullable();
                $table->text('oauth_refresh_token')->nullable();
                $table->string('oauth_email')->nullable();
                $table->timestamps();
            });
        }

        $legacy = Schema::hasTable('email_client_settings') ? DB::table('email_client_settings')->first() : null;
        $migrateLegacy = $legacy && DB::table('email_client_accounts')->doesntExist();
        $legacyAccountId = null;
        $oauthAccountId = null;
        if ($migrateLegacy && collect(['account_name', 'imap_host', 'imap_username', 'smtp_host', 'smtp_from_address'])->contains(fn ($column) => filled($legacy->{$column} ?? null))) {
            $legacyAccountId = DB::table('email_client_accounts')->insertGetId([
                'account_name' => $legacy->account_name ?: ($legacy->smtp_from_address ?: $legacy->imap_username ?: 'Manuelles Konto'),
                'type' => 'manual', 'imap_host' => $legacy->imap_host, 'imap_port' => $legacy->imap_port, 'imap_username' => $legacy->imap_username,
                'imap_password' => $legacy->imap_password, 'imap_encryption' => $legacy->imap_encryption, 'imap_folder' => $legacy->imap_folder,
                'smtp_host' => $legacy->smtp_host, 'smtp_port' => $legacy->smtp_port, 'smtp_username' => $legacy->smtp_username,
                'smtp_password' => $legacy->smtp_password, 'smtp_encryption' => $legacy->smtp_encryption, 'smtp_from_address' => $legacy->smtp_from_address,
                'smtp_from_name' => $legacy->smtp_from_name, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach (['google', 'microsoft'] as $provider) {
            $tokenColumn = "{$provider}_oauth_refresh_token";
            if ($migrateLegacy && filled($legacy->{$tokenColumn} ?? null)) {
                $id = DB::table('email_client_accounts')->insertGetId([
                    'account_name' => $legacy->oauth_email ?: ucfirst($provider), 'type' => 'oauth', 'oauth_provider' => $provider,
                    'oauth_refresh_token' => $legacy->{$tokenColumn}, 'oauth_email' => $legacy->oauth_provider === $provider ? $legacy->oauth_email : null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $oauthAccountId ??= $id;
            }
        }

        if (! Schema::hasColumn('email_client_messages', 'account_id')) {
            Schema::table('email_client_messages', function (Blueprint $table) {
                $table->foreignId('account_id')->nullable()->after('id')->constrained('email_client_accounts')->cascadeOnDelete();
            });
        }
        if ($this->hasIndex('email_client_messages', 'email_client_messages_provider_provider_message_id_unique')) {
            Schema::table('email_client_messages', fn (Blueprint $table) => $table->dropUnique('email_client_messages_provider_provider_message_id_unique'));
        }
        if (! $this->hasIndex('email_client_messages', 'ecm_account_provider_message_unique')) {
            Schema::table('email_client_messages', fn (Blueprint $table) => $table->unique(['account_id', 'provider', 'provider_message_id'], 'ecm_account_provider_message_unique'));
        }
        if (! $this->hasIndex('email_client_messages', 'email_client_messages_account_id_folder_id_received_at_index')) {
            Schema::table('email_client_messages', fn (Blueprint $table) => $table->index(['account_id', 'folder_id', 'received_at']));
        }
        if (! Schema::hasColumn('email_client_storage', 'account_id')) {
            Schema::table('email_client_storage', function (Blueprint $table) {
                $table->foreignId('account_id')->nullable()->after('id')->constrained('email_client_accounts')->cascadeOnDelete();
                $table->unique('account_id');
            });
        }
        if ($oauthAccountId ?? $legacyAccountId) {
            $accountId = $oauthAccountId ?? $legacyAccountId;
            DB::table('email_client_messages')->whereNull('account_id')->update(['account_id' => $accountId]);
            DB::table('email_client_storage')->whereNull('account_id')->update(['account_id' => $accountId]);
        } elseif (DB::table('email_client_messages')->exists() || DB::table('email_client_storage')->exists()) {
            $accountId = DB::table('email_client_accounts')->insertGetId([
                'account_name' => 'Migriertes Konto',
                'type' => 'manual',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('email_client_messages')->whereNull('account_id')->update(['account_id' => $accountId]);
            DB::table('email_client_storage')->whereNull('account_id')->update(['account_id' => $accountId]);
        }
    }

    public function down(): void
    {
        Schema::table('email_client_messages', function (Blueprint $table) {
            $table->dropForeign(['account_id']);
            $table->dropUnique('ecm_account_provider_message_unique');
            $table->unique(['provider', 'provider_message_id']);
            $table->dropIndex(['account_id', 'folder_id', 'received_at']);
            $table->dropColumn('account_id');
        });
        Schema::table('email_client_storage', function (Blueprint $table) {
            $table->dropForeign(['account_id']);
            $table->dropUnique(['account_id']);
            $table->dropColumn('account_id');
        });
        Schema::dropIfExists('email_client_accounts');
    }

    private function hasIndex(string $table, string $index): bool
    {
        return collect(DB::select("SHOW INDEX FROM `{$table}`"))
            ->contains(fn (object $row) => $row->Key_name === $index);
    }
};
