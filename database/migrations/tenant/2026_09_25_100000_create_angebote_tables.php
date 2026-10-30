<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('angebote', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('angebotsnummer')->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('kunde_name')->nullable();
            $table->string('kunde_firma')->nullable();
            $table->string('kunde_email');
            $table->string('kunde_strasse')->nullable();
            $table->string('kunde_plz')->nullable();
            $table->string('kunde_ort')->nullable();
            $table->string('kunde_land', 2)->default('DE');
            $table->text('notizen')->nullable();
            $table->date('gueltig_bis');
            $table->enum('status', ['entwurf', 'versendet', 'annahme_ausstehend', 'angenommen', 'abgelehnt', 'abgelaufen', 'widerrufen'])->default('entwurf')->index();
            $table->boolean('ist_kleinunternehmer')->default(false);
            $table->string('public_token_hash', 64)->nullable()->unique();
            $table->timestamp('public_token_expires_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('rechnung_auftrag_id')->nullable()->constrained('rechnung_auftraege')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('angebot_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('angebot_id')->constrained('angebote')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('beschreibung');
            $table->decimal('menge', 12, 2);
            $table->string('einheit', 10)->default('Stk');
            $table->decimal('einzelpreis', 12, 2);
            $table->decimal('steuersatz', 5, 2)->default(19);
            $table->decimal('rabatt', 5, 2)->default(0);
            $table->text('notizen')->nullable();
            $table->timestamps();
        });

        Schema::create('angebots_versionen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('angebot_id')->constrained('angebote')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->string('pdf_path');
            $table->string('content_hash', 64);
            $table->timestamp('archiviert_am');
            $table->timestamps();
            $table->unique(['angebot_id', 'version']);
        });

        Schema::create('angebots_ereignisse', function (Blueprint $table) {
            $table->id();
            $table->foreignId('angebot_id')->constrained('angebote')->restrictOnDelete();
            $table->foreignId('angebots_version_id')->nullable()->constrained('angebots_versionen')->nullOnDelete();
            $table->string('typ');
            $table->string('actor_email')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('token_hash', 64)->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('bestaetigt_am')->nullable();
            $table->json('daten')->nullable();
            $table->string('previous_hash', 64)->nullable();
            $table->string('event_hash', 64)->unique();
            $table->timestamp('ereignet_am');
            $table->timestamps();
            $table->index(['angebot_id', 'typ']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('angebots_ereignisse');
        Schema::dropIfExists('angebots_versionen');
        Schema::dropIfExists('angebot_positions');
        Schema::dropIfExists('angebote');
    }
};
