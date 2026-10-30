<?php

namespace App\Services\Billing;

use App\Models\Billing\Angebot;
use App\Models\Billing\AngebotsEreignis;
use App\Models\Billing\AngebotsVersion;
use App\Models\Billing\RechnungAuftrag;
use App\Models\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AngebotArchivService
{
    public function archive(Angebot $angebot, Tenant $tenant): AngebotsVersion
    {
        $angebot->loadMissing('positions');
        $version = ((int) $angebot->versionen()->max('version')) + 1;
        $snapshot = $this->snapshot($angebot);
        $pdf = Pdf::loadView('angebote.pdf', ['angebot' => $angebot, 'tenant' => $tenant])
            ->setPaper('a4')->setOption('isRemoteEnabled', false)->output();
        $path = "angebote/{$tenant->id}/{$angebot->angebotsnummer}/v{$version}.pdf";
        Storage::disk('local')->put($path, $pdf);

        return $angebot->versionen()->create([
            'version' => $version,
            'snapshot' => $snapshot,
            'pdf_path' => $path,
            'content_hash' => hash('sha256', $pdf),
            'archiviert_am' => now(),
        ]);
    }

    public function record(Angebot $angebot, string $type, Request|null $request = null, array $data = [], AngebotsVersion|null $version = null, ?string $tokenHash = null, ?\DateTimeInterface $expiresAt = null): AngebotsEreignis
    {
        $previous = $angebot->ereignisse()->lockForUpdate()->latest('id')->value('event_hash');
        $occurredAt = now();
        $payload = [
            'angebot_id' => $angebot->id,
            'version_id' => $version?->id,
            'type' => $type,
            'actor_email' => $data['actor_email'] ?? null,
            'token_hash' => $tokenHash,
            'data' => $data,
            'previous_hash' => $previous,
            'occurred_at' => $occurredAt->toIso8601String(),
        ];

        return $angebot->ereignisse()->create([
            'angebots_version_id' => $version?->id,
            'typ' => $type,
            'actor_email' => $data['actor_email'] ?? null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'token_hash' => $tokenHash,
            'token_expires_at' => $expiresAt,
            'daten' => $data,
            'previous_hash' => $previous,
            'event_hash' => hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR)),
            'ereignet_am' => $occurredAt,
        ]);
    }

    public function createOrder(Angebot $angebot): RechnungAuftrag
    {
        $angebot->loadMissing('positions');
        $auftrag = RechnungAuftrag::create([
            'tenant_id' => $angebot->tenant_id,
            'bezeichnung' => "Angebot {$angebot->angebotsnummer}",
            'typ' => RechnungAuftrag::TYP_EINMALIG,
            'customer_id' => $angebot->customer_id,
            'kunde_name' => $angebot->kunde_name,
            'kunde_firma' => $angebot->kunde_firma,
            'kunde_email' => $angebot->kunde_email,
            'kunde_strasse' => $angebot->kunde_strasse,
            'kunde_plz' => $angebot->kunde_plz,
            'kunde_ort' => $angebot->kunde_ort,
            'kunde_land' => $angebot->kunde_land,
            'faelligkeit_tage' => 30,
            'startdatum' => now()->toDateString(),
            'naechste_erstellung' => now()->toDateString(),
            'aktiv' => false,
            'ist_kleinunternehmer' => $angebot->ist_kleinunternehmer,
            'notizen' => "Erstellt aus angenommenem Angebot {$angebot->angebotsnummer}.",
        ]);

        foreach ($angebot->positions as $position) {
            $auftrag->positions()->create([
                'position' => $position->position, 'beschreibung' => $position->beschreibung,
                'menge' => $position->menge, 'einheit' => $position->einheit,
                'einzelpreis' => $position->einzelpreis, 'steuersatz' => $position->steuersatz,
                'rabatt' => $position->rabatt, 'notizen' => $position->notizen,
            ]);
        }

        return $auftrag;
    }

    private function snapshot(Angebot $angebot): array
    {
        return [
            'angebot' => $angebot->only(['angebotsnummer', 'customer_id', 'kunde_name', 'kunde_firma', 'kunde_email', 'kunde_strasse', 'kunde_plz', 'kunde_ort', 'kunde_land', 'notizen', 'gueltig_bis', 'ist_kleinunternehmer']),
            'positionen' => $angebot->positions->map(fn ($position) => $position->only(['position', 'beschreibung', 'menge', 'einheit', 'einzelpreis', 'steuersatz', 'rabatt', 'notizen']))->all(),
            'summen' => ['netto' => $angebot->nettobetrag(), 'steuer' => $angebot->steuerbetrag(), 'brutto' => $angebot->bruttobetrag()],
        ];
    }
}
