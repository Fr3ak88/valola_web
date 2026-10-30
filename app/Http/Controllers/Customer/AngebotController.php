<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Billing\Angebot;
use App\Services\Billing\AngebotAcceptanceService;
use App\Services\Billing\AngebotArchivService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AngebotController extends Controller
{
    public function index(Request $request)
    {
        $angebote = Angebot::where('customer_id', $request->user('customer')->id)->whereNotIn('status', [Angebot::STATUS_ENTWURF])->latest()->paginate(15);
        return view('customer.angebote.index', compact('angebote'));
    }

    public function show(Request $request, Angebot $angebot)
    {
        abort_unless($angebot->customer_id === $request->user('customer')->id && $angebot->status !== Angebot::STATUS_ENTWURF, 404);
        $angebot->load('positions');
        return view('customer.angebote.show', compact('angebot'));
    }

    public function pdf(Request $request, Angebot $angebot)
    {
        abort_unless($angebot->customer_id === $request->user('customer')->id, 404);
        $version = $angebot->versionen()->latest('version')->firstOrFail();
        return Storage::disk('local')->download($version->pdf_path, "{$angebot->angebotsnummer}.pdf", ['Content-Type' => 'application/pdf']);
    }

    public function requestAcceptance(Request $request, Angebot $angebot, AngebotAcceptanceService $acceptance)
    {
        abort_unless($angebot->customer_id === $request->user('customer')->id && $angebot->status !== Angebot::STATUS_ENTWURF, 404);
        $acceptance->request($angebot, $request);
        return back()->with('success', 'Wir haben einen Bestätigungslink an Ihre Angebots-E-Mail-Adresse gesendet.');
    }

    public function decline(Request $request, Angebot $angebot, AngebotArchivService $archive)
    {
        abort_unless($angebot->customer_id === $request->user('customer')->id && $angebot->status !== Angebot::STATUS_ENTWURF, 404);
        abort_if($angebot->isFinal() || $angebot->isExpired(), 422, 'Dieses Angebot kann nicht mehr abgelehnt werden.');

        DB::transaction(function () use ($angebot, $request, $archive) {
            $version = $angebot->versionen()->latest('version')->firstOrFail();
            $angebot->update([
                'status' => Angebot::STATUS_ABGELEHNT,
                'public_token_hash' => null,
                'public_token_expires_at' => now(),
            ]);
            $archive->record($angebot, 'abgelehnt', $request, [
                'actor_email' => $request->user('customer')->email,
            ], $version);
        });

        return redirect()->route('customer.offers.index')->with('success', 'Das Angebot wurde abgelehnt.');
    }
}
