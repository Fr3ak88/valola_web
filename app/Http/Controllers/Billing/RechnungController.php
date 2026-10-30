<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Email\EmailSettingsController;

use App\Models\Billing\Rechnung;
use App\Models\Billing\RechnungPosition;
use App\Services\Billing\ZugferdService;
use App\Models\Crm\Customer;
use App\Mail\RechnungVersendetMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class RechnungController extends Controller
{
    public function index(Request $request)
    {
        $sortable = ['rechnungsnummer', 'datum', 'faelligkeitsdatum', 'bruttobetrag', 'status'];
        $physicalSorts = ['rechnungsnummer' => 'invoice_number', 'datum' => 'date', 'faelligkeitsdatum' => 'due_date', 'bruttobetrag' => 'gross_amount', 'status' => 'status'];

        if ($request->boolean('reset')) {
            $request->session()->forget(['rechnungen.sort', 'rechnungen.direction']);
        }

        if ($request->filled('sort') && in_array($request->input('sort'), $sortable, true)) {
            $sort = $request->input('sort');
            $request->session()->put('rechnungen.sort', $sort);
        } else {
            $sort = $request->session()->get('rechnungen.sort', 'datum');
            if (!in_array($sort, $sortable, true)) {
                $sort = 'datum';
            }
        }

        $direction = strtolower((string) $request->input('direction'));
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = $request->session()->get('rechnungen.direction', 'desc');
            if (!in_array($direction, ['asc', 'desc'], true)) {
                $direction = 'desc';
            }
        } else {
            $request->session()->put('rechnungen.direction', $direction);
        }

        $query = Rechnung::query();

        // Standard: Stornobelege ausblenden
        if ($request->input('status') !== 'stornobelege') {
            $query->where('is_cancellation', false);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_company', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%")
                  ->orWhere('intern_ref', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            if ($status === 'stornobelege') {
                $query->where('is_cancellation', true);
            } elseif (in_array($status, Rechnung::STATUSES)) {
                $query->where('status', $status);
            }
        }

        $rechnungen = $query->orderBy($physicalSorts[$sort], $direction)->paginate(25)->withQueryString();

        $stats = [
            'total'        => Rechnung::where('is_cancellation', false)->count(),
            'draft'        => Rechnung::where('status', Rechnung::STATUS_DRAFT)->where('is_cancellation', false)->count(),
            'bestaetigt'   => Rechnung::where('status', Rechnung::STATUS_BESTAETIGT)->where('is_cancellation', false)->count(),
            'offen'        => Rechnung::where('status', Rechnung::STATUS_VERSENDET)->where('is_cancellation', false)->count(),
            'bezahlt'      => Rechnung::where('status', Rechnung::STATUS_BEZAHLT)->where('is_cancellation', false)->count(),
            'ueberfaellig' => Rechnung::where('status', Rechnung::STATUS_UEBERFAELLIG)->where('is_cancellation', false)->count(),
            'storniert'    => Rechnung::where('status', Rechnung::STATUS_STORNIERT)->where('is_cancellation', false)->count(),
            'stornobelege' => Rechnung::where('is_cancellation', true)->count(),
        ];

        return view('rechnungen.index', compact('rechnungen', 'stats', 'sort', 'direction'));
    }

    public function create()
    {
        $customers = Customer::where('tenant_id', auth()->user()->tenant_id)->orderBy('name')->get();
        $tenant = auth()->user()->tenant;

        return view('rechnungen.create', compact('customers', 'tenant'));
    }

    public function store(Request $request)
    {
        $tenant = auth()->user()->tenant;
        $istKleinunternehmer = (bool) $tenant->kleinunternehmer;

        if ($istKleinunternehmer && blank($tenant->ust_id) && blank($tenant->steuernummer)) {
            return back()->withInput()->withErrors([
                'steuerdaten' => __('billing.small_business_tax_data_required'),
            ]);
        }

        $validated = $request->validate([
            'kunde_name'         => 'nullable|string|max:255',
            'kunde_firma'        => 'nullable|string|max:255',
            'kunde_email'        => 'nullable|email|max:255',
            'customer_id'        => 'nullable|integer',
            'kunde_strasse'      => 'nullable|string|max:255',
            'kunde_plz'          => 'nullable|string|max:20',
            'kunde_ort'          => 'nullable|string|max:255',
            'kunde_land'         => 'nullable|string|size:2',
            'kunde_steuernummer' => 'nullable|string|max:50',
            'datum'              => 'required|date',
            'faelligkeitsdatum'  => 'required|date',
            'leistungsdatum'     => 'nullable|date',
            'steuersatz'         => 'required|numeric|min:0|max:100',
            'notizen'            => 'nullable|string',
            'intern_ref'         => 'nullable|string|max:100',
            'positions'          => 'required|array|min:1',
            'positions.*.beschreibung' => 'required|string|max:255',
            'positions.*.menge'        => 'required|numeric|min:0.01',
            'positions.*.einheit'      => 'nullable|string|max:10',
            'positions.*.einzelpreis'  => 'required|numeric|min:0',
            'positions.*.produkt_id'   => 'nullable|integer|exists:products,id',
        ]);

        $customerId = Customer::where('tenant_id', auth()->user()->tenant_id)
            ->whereKey($validated['customer_id'] ?? null)
            ->value('id');

        $rechnung = DB::transaction(function () use ($validated, $customerId, $istKleinunternehmer) {
            $rechnung = Rechnung::create([
                'customer_id'       => $customerId,
                'kunde_name'        => $validated['kunde_name'] ?? null,
                'kunde_firma'       => $validated['kunde_firma'] ?? null,
                'kunde_email'       => $validated['kunde_email'] ?? null,
                'kunde_strasse'     => $validated['kunde_strasse'] ?? null,
                'kunde_plz'         => $validated['kunde_plz'] ?? null,
                'kunde_ort'         => $validated['kunde_ort'] ?? null,
                'kunde_land'        => $validated['kunde_land'] ?? 'DE',
                'kunde_steuernummer'=> $validated['kunde_steuernummer'] ?? null,
                'datum'             => $validated['datum'],
                'faelligkeitsdatum' => $validated['faelligkeitsdatum'],
                'leistungsdatum'    => $validated['leistungsdatum'] ?? null,
                'steuersatz'        => $istKleinunternehmer ? 0 : $validated['steuersatz'],
                'ist_kleinunternehmer' => $istKleinunternehmer,
                'notizen'           => $validated['notizen'] ?? null,
                'intern_ref'        => $validated['intern_ref'] ?? null,
            ]);

            foreach ($validated['positions'] as $i => $pos) {
                $netto = round($pos['menge'] * $pos['einzelpreis'], 2);

                $rechnung->positions()->create([
                    'position'     => $i + 1,
                    'beschreibung' => $pos['beschreibung'],
                    'menge'        => $pos['menge'],
                    'einheit'      => $pos['einheit'] ?? 'Stk',
                    'einzelpreis'  => $pos['einzelpreis'],
                    'nettobetrag'  => $netto,
                    'steuersatz'   => $istKleinunternehmer ? 0 : $validated['steuersatz'],
                    'produkt_id'   => $pos['produkt_id'] ?? null,
                ]);
            }

            $rechnung->recalculate();

            return $rechnung;
        });

        return redirect()
            ->route('rechnungen.show', $rechnung)
            ->with('success', __('billing.invoice_created', ['number' => $rechnung->rechnungsnummer]));
    }

    public function show(int $rechnungId)
    {
        $rechnung = $this->rechnung($rechnungId);
        $rechnung->load('positions');

        $tenant = auth()->user()->tenant;

        return view('rechnungen.show', compact('rechnung', 'tenant'));
    }

    public function edit(int $rechnungId)
    {
        $rechnung = $this->rechnung($rechnungId);
        abort_unless($rechnung->isEditable(), 422, __('billing.invoice_not_editable'));

        $rechnung->load('positions');
        $customers = Customer::where('tenant_id', auth()->user()->tenant_id)->orderBy('name')->get();
        $tenant = auth()->user()->tenant;

        return view('rechnungen.edit', compact('rechnung', 'customers', 'tenant'));
    }

    public function update(Request $request, int $rechnungId)
    {
        $rechnung = $this->rechnung($rechnungId);
        abort_unless($rechnung->isEditable(), 422, __('billing.invoice_not_editable'));

        $validated = $request->validate([
            'kunde_name'         => 'nullable|string|max:255',
            'kunde_firma'        => 'nullable|string|max:255',
            'kunde_email'        => 'nullable|email|max:255',
            'kunde_strasse'      => 'nullable|string|max:255',
            'kunde_plz'          => 'nullable|string|max:20',
            'kunde_ort'          => 'nullable|string|max:255',
            'kunde_land'         => 'nullable|string|size:2',
            'kunde_steuernummer' => 'nullable|string|max:50',
            'datum'              => 'required|date',
            'faelligkeitsdatum'  => 'required|date',
            'leistungsdatum'     => 'nullable|date',
            'steuersatz'         => 'required|numeric|min:0|max:100',
            'notizen'            => 'nullable|string',
            'intern_ref'         => 'nullable|string|max:100',
            'positions'          => 'required|array|min:1',
            'positions.*.beschreibung' => 'required|string|max:255',
            'positions.*.menge'        => 'required|numeric|min:0.01',
            'positions.*.einheit'      => 'nullable|string|max:10',
            'positions.*.einzelpreis'  => 'required|numeric|min:0',
            'positions.*.produkt_id'   => 'nullable|integer|exists:products,id',
        ]);

        DB::transaction(function () use ($validated, $rechnung) {
            $steuersatz = $rechnung->ist_kleinunternehmer ? 0 : $validated['steuersatz'];

            $rechnung->update([
                'kunde_name'        => $validated['kunde_name'] ?? null,
                'kunde_firma'       => $validated['kunde_firma'] ?? null,
                'kunde_email'       => $validated['kunde_email'] ?? null,
                'kunde_strasse'     => $validated['kunde_strasse'] ?? null,
                'kunde_plz'         => $validated['kunde_plz'] ?? null,
                'kunde_ort'         => $validated['kunde_ort'] ?? null,
                'kunde_land'        => $validated['kunde_land'] ?? 'DE',
                'kunde_steuernummer'=> $validated['kunde_steuernummer'] ?? null,
                'datum'             => $validated['datum'],
                'faelligkeitsdatum' => $validated['faelligkeitsdatum'],
                'leistungsdatum'    => $validated['leistungsdatum'] ?? null,
                'steuersatz'        => $steuersatz,
                'notizen'           => $validated['notizen'] ?? null,
                'intern_ref'        => $validated['intern_ref'] ?? null,
            ]);

            $rechnung->positions()->delete();

            foreach ($validated['positions'] as $i => $pos) {
                $netto = round($pos['menge'] * $pos['einzelpreis'], 2);

                $rechnung->positions()->create([
                    'position'     => $i + 1,
                    'beschreibung' => $pos['beschreibung'],
                    'menge'        => $pos['menge'],
                    'einheit'      => $pos['einheit'] ?? 'Stk',
                    'einzelpreis'  => $pos['einzelpreis'],
                    'nettobetrag'  => $netto,
                    'steuersatz'   => $steuersatz,
                    'produkt_id'   => $pos['produkt_id'] ?? null,
                ]);
            }

            $rechnung->recalculate();
        });

        return redirect()
            ->route('rechnungen.show', $rechnung)
            ->with('success', __('billing.invoice_updated'));
    }

    public function destroy(int $rechnungId)
    {
        $rechnung = $this->rechnung($rechnungId);
        abort_unless($rechnung->isDraft(), 403, __('billing.invoice_deleted'));
        $rechnung->delete();

        return redirect()->route('rechnungen.index')->with('success', __('billing.invoice_deleted'));
    }

    // ── PDF Export ───────────────────────────────────────────

    public function pdf(int $rechnungId)
    {
        $rechnung = $this->rechnung($rechnungId);
        abort_unless($rechnung->rechnungsnummer, 422, __('billing.draft_pdf_unavailable'));
        $tenant = auth()->user()->tenant;
        $service = new ZugferdService($tenant);

        $relativePath = $service->generatePdf($rechnung);

        if (!$rechnung->pdf_path) {
            $rechnung->update(['pdf_path' => $relativePath]);
        }

        $absolutePath = storage_path("app/{$relativePath}");

        return response()->download($absolutePath, $rechnung->rechnungsnummer . '.pdf');
    }

    public function pdfView(int $rechnungId)
    {
        $rechnung = $this->rechnung($rechnungId);
        abort_unless($rechnung->rechnungsnummer, 422, __('billing.draft_pdf_unavailable'));
        $tenant = auth()->user()->tenant;
        $service = new ZugferdService($tenant);

        $relativePath = $rechnung->pdf_path;

        // A tenant template can change after the invoice PDF was first generated.
        // Do not serve that stale file in the embedded PDF preview.
        if ($tenant->uses_custom_templates || !$relativePath || !file_exists(storage_path("app/{$relativePath}"))) {
            $relativePath = $service->generatePdf($rechnung);
            $rechnung->update(['pdf_path' => $relativePath]);
        }

        $absolutePath = storage_path("app/{$relativePath}");

        return response()->file($absolutePath, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    // ── Storno PDF ──────────────────────────────────────────

    public function stornoPdf(int $rechnungId)
    {
        $rechnung = $this->rechnung($rechnungId);
        $storno = $rechnung->stornoBeleg()->first();

        if (!$storno) {
            return back()->with('error', __('billing.no_credit_note'));
        }

        $tenant = auth()->user()->tenant;
        $service = new ZugferdService($tenant);

        $relativePath = $storno->storno_pdf_path;

        if (!$relativePath || !file_exists(storage_path("app/{$relativePath}"))) {
            $relativePath = $service->generateStornoPdf($storno);
            $storno->update(['storno_pdf_path' => $relativePath]);
        }

        $absolutePath = storage_path("app/{$relativePath}");

        return response()->download($absolutePath, 'Stornobeleg-' . $storno->rechnungsnummer . '.pdf');
    }

    public function stornoPdfView(int $rechnungId)
    {
        $rechnung = $this->rechnung($rechnungId);
        $storno = $rechnung->stornoBeleg()->first();

        if (!$storno) {
            return back()->with('error', __('billing.no_credit_note'));
        }

        $tenant = auth()->user()->tenant;
        $service = new ZugferdService($tenant);

        $relativePath = $storno->storno_pdf_path;

        if (!$relativePath || !file_exists(storage_path("app/{$relativePath}"))) {
            $relativePath = $service->generateStornoPdf($storno);
            $storno->update(['storno_pdf_path' => $relativePath]);
        }

        $absolutePath = storage_path("app/{$relativePath}");

        return response()->file($absolutePath, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    // ── Duplizieren ─────────────────────────────────────────

    public function duplicate(int $rechnungId)
    {
        $rechnung = $this->rechnung($rechnungId);
        $newRechnung = $rechnung->replicate();
        $newRechnung->status = Rechnung::STATUS_DRAFT;
        $newRechnung->datum = now()->toDateString();
        $newRechnung->faelligkeitsdatum = now()->addDays(30)->toDateString();
        $newRechnung->rechnungsnummer = null; // auto-generate
        $newRechnung->nettobetrag = 0;
        $newRechnung->steuerbetrag = 0;
        $newRechnung->bruttobetrag = 0;
        $newRechnung->save();

        foreach ($rechnung->positions as $pos) {
            $newPos = $pos->replicate();
            $newPos->rechnung_id = $newRechnung->id;
            $newPos->save();
        }

        $newRechnung->recalculate();

        return redirect()
            ->route('rechnungen.show', $newRechnung)
            ->with('success', __('billing.invoice_created', ['number' => $newRechnung->rechnungsnummer]));
    }

    // ── Status ändern ───────────────────────────────────────

    public function status(Request $request, int $rechnungId)
    {
        $rechnung = $this->rechnung($rechnungId);
        $request->validate([
            'status' => 'required|in:bestaetigt,bezahlt,storniert',
        ]);

        $data = ['status' => $request->status];

        if ($request->status === Rechnung::STATUS_BESTAETIGT) {
            $rechnung->assignRechnungsnummer();
        }

        if ($request->status === 'bezahlt') {
            $data['bezahldatum'] = now()->toDateString();
        }

        $rechnung->update($data);

        // Stornobeleg erstellen
        if ($request->status === 'storniert') {
            $storno = $rechnung->createStornoBeleg();

            // PDF generieren
            $tenant = auth()->user()->tenant;
            $service = new ZugferdService($tenant);
            $stornoPdfPath = $service->generateStornoPdf($storno);
            $storno->update(['storno_pdf_path' => $stornoPdfPath]);

            return back()->with('success', __('billing.invoice_cancelled', ['number' => $storno->rechnungsnummer]));
        }

        return back()->with('success', __('billing.status_updated'));
    }

    // ── E-Mail versenden ────────────────────────────────────

    public function sendEmail(Request $request, int $rechnungId)
    {
        $rechnung = $this->rechnung($rechnungId);
        $request->validate([
            'email' => 'required|email',
        ]);

        $tenant = auth()->user()->tenant;

        try {
            $sent = EmailSettingsController::sendFromTenant($tenant, function ($mailer) use ($request, $rechnung, $tenant) {
                $mailer->to($request->email)->send(new RechnungVersendetMail($rechnung, $tenant));

                return true;
            });
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', 'Die Rechnung konnte nicht per E-Mail versendet werden.');
        }

        if (! $sent) {
            return back()->with('error', 'Bitte hinterlegen Sie zuerst die SMTP-Einstellungen für den Rechnungsversand.');
        }

        if ($rechnung->isBestaetigt()) {
            $rechnung->update(['status' => Rechnung::STATUS_VERSENDET]);
        }

        return back()->with('success', __('billing.invoice_sent', ['email' => $request->email]));
    }

    // ── Mahnung versenden ───────────────────────────────────

    public function sendMahnung(Request $request, int $rechnungId)
    {
        $rechnung = $this->rechnung($rechnungId);
        $request->validate([
            'email'       => 'required|email',
            'mahnung_text' => 'nullable|string',
        ]);

        $tenant = auth()->user()->tenant;

        Mail::to($request->email)
            ->send(new \App\Mail\MahnungMail($rechnung, $tenant, $request->mahnung_text));

        $rechnung->sendMahnung($request->mahnung_text);

        return back()->with('success', __('billing.reminder_sent', ['email' => $request->email]));
    }

    // ── Kunde auswählen (AJAX) ──────────────────────────────

    public function getCustomer(Customer $customer)
    {
        abort_if(
            $customer->tenant_id !== auth()->user()->tenant_id && ! auth()->user()->isSuperadmin(),
            403,
        );

        return response()->json([
            'name'     => $customer->name,
            'firma'    => $customer->company,
            'email'    => $customer->email,
            'strasse'  => $customer->street,
            'plz'      => $customer->zip,
            'ort'      => $customer->city,
            'land'     => $customer->country,
        ]);
    }

    private function rechnung(int $rechnungId): Rechnung
    {
        return Rechnung::on('tenant')
            ->withoutGlobalScope('tenant')
            ->whereKey($rechnungId)
            ->firstOrFail();
    }
}
