<?php

namespace App\Services\Billing;

use App\Http\Controllers\Email\EmailSettingsController;
use App\Mail\AngebotAnnahmeBestaetigungMail;
use App\Models\Billing\Angebot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AngebotAcceptanceService
{
    public function __construct(private AngebotArchivService $archive) {}

    public function request(Angebot $angebot, Request $request): void
    {
        abort_if($angebot->isFinal() || $angebot->isExpired(), 422, 'Dieses Angebot kann nicht mehr angenommen werden.');

        $tenant = $angebot->tenant;
        abort_if(! $tenant->smtp_host || ! $tenant->smtp_from_address, 422, 'Der Absender für Angebots-E-Mails ist nicht konfiguriert.');

        $confirmationToken = Str::random(64);
        $expiresAt = now()->addHours(24);
        $version = $angebot->versionen()->latest('version')->firstOrFail();

        DB::transaction(function () use ($angebot, $request, $confirmationToken, $expiresAt, $version) {
            $this->archive->record($angebot, 'annahme_angefordert', $request, [
                'actor_email' => $angebot->kunde_email,
                'declaration' => 'Mit der Bestätigung per E-Mail nehme ich dieses Angebot verbindlich an.',
            ], $version, hash('sha256', $confirmationToken), $expiresAt);
            $angebot->update(['status' => Angebot::STATUS_ANNAHME_AUSSTEHEND]);
        });

        EmailSettingsController::sendFromTenant($tenant, function ($mailer) use ($angebot, $confirmationToken) {
            $mailer->to($angebot->kunde_email)->send(new AngebotAnnahmeBestaetigungMail(
                $angebot,
                route('customer.offers.public.confirm', $confirmationToken),
            ));
        });
    }
}
