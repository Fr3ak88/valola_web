<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Email\EmailSettingsController;
use App\Mail\AngebotVersendetMail;
use App\Models\Billing\Angebot;
use App\Models\Crm\Customer;
use App\Services\Billing\AngebotArchivService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AngebotController extends Controller
{
    public function index(Request $request)
    {
        $angebote = Angebot::with('positions')->when($request->filled('search'), function ($query) use ($request) {
            $search = $request->string('search');
            $query->where(fn ($q) => $q->where('offer_number', 'like', "%{$search}%")->orWhere('customer_name', 'like', "%{$search}%")->orWhere('customer_company', 'like', "%{$search}%"));
        })->latest()->paginate(25)->withQueryString();

        return view('angebote.index', compact('angebote'));
    }

    public function create()
    {
        return view('angebote.create', ['customers' => Customer::orderBy('name')->get(), 'tenant' => auth()->user()->tenant]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $angebot = DB::transaction(function () use ($data) {
            $angebot = Angebot::create(array_merge(collect($data)->except('positions')->all(), [
                'tenant_id' => auth()->user()->tenant_id,
                'status' => Angebot::STATUS_ENTWURF,
                'ist_kleinunternehmer' => auth()->user()->tenant->kleinunternehmer,
            ]));
            $this->storePositions($angebot, $data['positions']);
            return $angebot;
        });

        return redirect()->route('angebote.show', $angebot)->with('success', "Angebot {$angebot->angebotsnummer} wurde erstellt.");
    }

    public function show(Angebot $angebot)
    {
        $angebot->load(['positions', 'versionen', 'ereignisse', 'auftrag', 'documents']);
        return view('angebote.show', compact('angebot'));
    }

    public function send(Request $request, Angebot $angebot, AngebotArchivService $archive)
    {
        abort_unless($angebot->canBeSent(), 422, 'Nur Entwürfe oder widerrufene Angebote können versendet werden.');
        $request->validate(['email' => 'required|email']);
        $tenant = auth()->user()->tenant;
        abort_if(! $tenant->smtp_host || ! $tenant->smtp_from_address, 422, 'Bitte konfigurieren Sie zuerst die allgemeine Versand-E-Mail-Adresse.');
        $token = Str::random(64);
        $url = route('customer.offers.public.show', $token);
        $acceptUrl = route('customer.offers.public.accept-email', $token);

        DB::transaction(function () use ($angebot, $request, $archive, $token) {
            $version = $archive->archive($angebot, auth()->user()->tenant);
            $angebot->update([
                'kunde_email' => $request->input('email'), 'status' => Angebot::STATUS_VERSENDET,
                'public_token_hash' => hash('sha256', $token), 'public_token_expires_at' => $angebot->gueltig_bis->endOfDay(), 'sent_at' => now(),
            ]);
            $archive->record($angebot, 'versendet', $request, ['actor_email' => auth()->user()->email, 'recipient_email' => $request->input('email'), 'document_hash' => $version->content_hash], $version, hash('sha256', $token), $angebot->gueltig_bis->endOfDay());
        });

        EmailSettingsController::sendFromTenant($tenant, function ($mailer) use ($request, $angebot, $url, $acceptUrl) {
            $mailer->to($request->input('email'))->send(new AngebotVersendetMail($angebot, $url, $acceptUrl));
        });
        return back()->with('success', 'Angebot wurde versendet und revisionssicher archiviert.');
    }

    public function revoke(Request $request, Angebot $angebot, AngebotArchivService $archive)
    {
        abort_if($angebot->isFinal(), 422, 'Finalisierte Angebote können nicht widerrufen werden.');
        DB::transaction(function () use ($angebot, $archive, $request) {
            $angebot->update(['status' => Angebot::STATUS_WIDERRUFEN, 'public_token_hash' => null, 'public_token_expires_at' => now()]);
            $archive->record($angebot, 'widerrufen', $request, ['actor_email' => auth()->user()->email]);
        });
        return back()->with('success', 'Angebot wurde widerrufen.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'customer_id' => 'nullable|exists:customers,id', 'kunde_name' => 'nullable|string|max:255', 'kunde_firma' => 'nullable|string|max:255',
            'kunde_email' => 'required|email|max:255', 'kunde_strasse' => 'nullable|string|max:255', 'kunde_plz' => 'nullable|string|max:20',
            'kunde_ort' => 'nullable|string|max:255', 'kunde_land' => 'nullable|string|size:2', 'notizen' => 'nullable|string|max:5000',
            'gueltig_bis' => 'required|date|after_or_equal:today', 'positions' => 'required|array|min:1',
            'positions.*.beschreibung' => 'required|string|max:255', 'positions.*.menge' => 'required|numeric|min:0.01',
            'positions.*.einheit' => 'nullable|string|max:10', 'positions.*.einzelpreis' => 'required|numeric|min:0',
            'positions.*.steuersatz' => 'required|numeric|min:0|max:100', 'positions.*.rabatt' => 'nullable|numeric|min:0|max:100', 'positions.*.notizen' => 'nullable|string|max:1000',
        ]);
    }

    private function storePositions(Angebot $angebot, array $positions): void
    {
        foreach ($positions as $index => $position) {
            $angebot->positions()->create(array_merge($position, ['position' => $index + 1, 'einheit' => $position['einheit'] ?? 'Stk', 'rabatt' => $position['rabatt'] ?? 0]));
        }
    }
}
