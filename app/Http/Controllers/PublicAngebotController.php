<?php

namespace App\Http\Controllers;

use App\Models\Billing\Angebot;
use App\Models\Billing\AngebotsEreignis;
use App\Services\Billing\AngebotAcceptanceService;
use App\Services\Billing\AngebotArchivService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicAngebotController extends Controller
{
    public function show(Request $request, string $token, AngebotArchivService $archive)
    {
        $angebot = $this->byPublicToken($token);
        if ($angebot->isExpired()) { $angebot->update(['status' => Angebot::STATUS_ABGELAUFEN]); abort(410, 'Dieses Angebot ist abgelaufen.'); }
        $version = $angebot->versionen()->latest('version')->firstOrFail();
        DB::transaction(fn () => $archive->record($angebot, 'angesehen', $request, [], $version, hash('sha256', $token)));
        return view('angebote.public.show', compact('angebot', 'version', 'token'));
    }

    public function requestAcceptance(Request $request, string $token, AngebotAcceptanceService $acceptance)
    {
        $angebot = $this->byPublicToken($token);
        $acceptance->request($angebot, $request);
        return back()->with('success', 'Wir haben einen Bestätigungslink an die Angebots-E-Mail-Adresse gesendet.');
    }

    public function requestAcceptanceFromEmail(Request $request, string $token, AngebotAcceptanceService $acceptance)
    {
        $angebot = $this->byPublicToken($token);
        $acceptance->request($angebot, $request);
        return redirect()->route('customer.offers.public.show', $token)->with('success', 'Wir haben einen Bestätigungslink an die Angebots-E-Mail-Adresse gesendet.');
    }

    public function confirm(Request $request, string $token, AngebotArchivService $archive)
    {
        $eventId = AngebotsEreignis::where('type', 'annahme_angefordert')->where('token_hash', hash('sha256', $token))->whereNull('confirmed_at')->where('token_expires_at', '>', now())->value('id');
        abort_unless($eventId, 404);
        $angebot = DB::transaction(function () use ($eventId, $request, $archive) {
            $event = AngebotsEreignis::lockForUpdate()->findOrFail($eventId);
            $angebot = $event->angebot()->lockForUpdate()->firstOrFail();
            abort_if($angebot->status === Angebot::STATUS_ANGENOMMEN, 422, 'Das Angebot wurde bereits angenommen.');
            abort_if($angebot->isExpired(), 422, 'Das Angebot ist abgelaufen.');
            $auftrag = $archive->createOrder($angebot);
            $angebot->update(['status' => Angebot::STATUS_ANGENOMMEN, 'accepted_at' => now(), 'rechnung_auftrag_id' => $auftrag->id, 'public_token_hash' => null]);
            $archive->record($angebot, 'angenommen', $request, ['actor_email' => $angebot->kunde_email, 'acceptance_request_event_id' => $event->id, 'declaration' => $event->daten['declaration'] ?? null], $event->version);
            return $angebot;
        });
        return view('angebote.public.confirmed', compact('angebot'));
    }

    private function byPublicToken(string $token): Angebot
    {
        return Angebot::where('public_token_hash', hash('sha256', $token))->firstOrFail();
    }
}
