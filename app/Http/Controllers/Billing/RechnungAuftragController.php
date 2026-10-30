<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;

use App\Models\Billing\RechnungAuftrag;
use App\Models\Billing\RechnungAuftragPosition;
use App\Models\Billing\Rechnung;
use App\Services\Billing\OrderServiceActionService;
use App\Enums\OrderUnit;
use App\Models\Crm\Customer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class RechnungAuftragController extends Controller
{
    public function index(Request $request)
    {
        $sortable = ['auftragsnummer', 'kunde', 'typ', 'intervall', 'startdatum', 'naechste_erstellung'];
        $physicalSorts = ['auftragsnummer' => 'order_number', 'typ' => 'type', 'intervall' => 'interval', 'startdatum' => 'start_date', 'naechste_erstellung' => 'next_generation'];

        if ($request->boolean('reset')) {
            $request->session()->forget(['auftraege.sort', 'auftraege.direction']);
        }

        if ($request->filled('sort') && in_array($request->input('sort'), $sortable, true)) {
            $sort = $request->input('sort');
            $request->session()->put('auftraege.sort', $sort);
        } else {
            $sort = $request->session()->get('auftraege.sort', 'auftragsnummer');
            if (!in_array($sort, $sortable, true)) {
                $sort = 'auftragsnummer';
            }
        }

        $direction = strtolower((string) $request->input('direction'));
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = $request->session()->get('auftraege.direction', 'desc');
            if (!in_array($direction, ['asc', 'desc'], true)) {
                $direction = 'desc';
            }
        } else {
            $request->session()->put('auftraege.direction', $direction);
        }

        $query = RechnungAuftrag::query()->with('positions');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_company', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }

        if ($typ = $request->input('typ')) {
            if (in_array($typ, array_keys(RechnungAuftrag::TYPEN), true)) {
                $query->where('type', $typ);
            }
        }

        if ($status = $request->input('status')) {
            if (in_array($status, ['erstellt', 'aktiv', 'pausiert', 'faellig', 'abgelaufen'], true)) {
                $query->where(function ($q) use ($status) {
                    match ($status) {
                        'erstellt'   => $q->where('type', RechnungAuftrag::TYP_EINMALIG),
                        'aktiv'      => $q->where('type', RechnungAuftrag::TYP_WIEDERKEHREND)->where('active', true)->where(fn($qq) => $qq->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString())),
                        'pausiert'   => $q->where('type', RechnungAuftrag::TYP_WIEDERKEHREND)->where('active', false),
                        'faellig'    => $q->where('type', RechnungAuftrag::TYP_WIEDERKEHREND)->where('active', true)->where('next_generation', '<=', now()->toDateString())->where(fn($qq) => $qq->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString())),
                        'abgelaufen' => $q->where('type', RechnungAuftrag::TYP_WIEDERKEHREND)->whereNotNull('end_date')->where('end_date', '<', now()->toDateString()),
                    };
                });
            }
        }

        if ($sort === 'kunde') {
            $query->orderByRaw("COALESCE(NULLIF(customer_company, ''), NULLIF(customer_name, ''), '') {$direction}");
        } else {
            $query->orderBy($physicalSorts[$sort], $direction);
        }

        $auftraege = $query->paginate(25)->withQueryString();

        $stats = [
            'total'        => RechnungAuftrag::count(),
            'erstellt'     => RechnungAuftrag::where('type', RechnungAuftrag::TYP_EINMALIG)->count(),
            'aktiv'        => RechnungAuftrag::where('type', RechnungAuftrag::TYP_WIEDERKEHREND)
                                ->where('active', true)
                                ->where(fn($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString()))
                                ->count(),
            'pausiert'     => RechnungAuftrag::where('type', RechnungAuftrag::TYP_WIEDERKEHREND)->where('active', false)->count(),
            'faellig'      => RechnungAuftrag::where('type', RechnungAuftrag::TYP_WIEDERKEHREND)
                                ->where('active', true)
                                ->where('next_generation', '<=', now()->toDateString())
                                ->where(fn($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString()))
                                ->count(),
            'abgelaufen'   => RechnungAuftrag::where('type', RechnungAuftrag::TYP_WIEDERKEHREND)->whereNotNull('end_date')->where('end_date', '<', now()->toDateString())->count(),
            'einmalig'     => RechnungAuftrag::where('type', RechnungAuftrag::TYP_EINMALIG)->count(),
            'wiederkehrend'=> RechnungAuftrag::where('type', RechnungAuftrag::TYP_WIEDERKEHREND)->count(),
        ];

        return view('rechnungen.auftraege.index', compact('auftraege', 'stats', 'sort', 'direction'));
    }

    public function create()
    {
        $customers = Customer::where('tenant_id', auth()->user()->tenant_id)
            ->orderBy('name')
            ->get();

        $tenant = auth()->user()->tenant;

        return view('rechnungen.auftraege.create', compact('customers', 'tenant'));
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
            'typ'                => 'required|in:einmalig,wiederkehrend',
            'customer_id'        => 'nullable|exists:customers,id',
            'kunde_name'         => 'nullable|string|max:255',
            'kunde_firma'        => 'nullable|string|max:255',
            'kunde_email'        => 'nullable|email|max:255',
            'kunde_strasse'      => 'nullable|string|max:255',
            'kunde_plz'          => 'nullable|string|max:20',
            'kunde_ort'          => 'nullable|string|max:255',
            'kunde_land'         => 'nullable|string|size:2',
            'kunde_steuernummer' => 'nullable|string|max:50',
            'intervall'          => 'required_if:typ,wiederkehrend|nullable|in:woechentlich,monatlich,vierteljaehrlich,jaehrlich',
            'faelligkeit_tage'   => 'required|integer|min:0|max:365',
            'notizen'            => 'nullable|string',
            'startdatum'         => 'required|date',
            'enddatum'           => 'nullable|date|after_or_equal:startdatum',
            'positions'          => 'required|array|min:1',
            'positions.*.beschreibung' => 'required|string|max:255',
            'positions.*.menge'        => 'required|numeric|min:0.01',
            'positions.*.einheit'      => 'nullable|string|max:10',
            'positions.*.einzelpreis'  => 'required|numeric|min:0',
            'positions.*.steuersatz'   => 'required|numeric|min:0|max:100',
            'positions.*.rabatt'       => 'nullable|numeric|min:0|max:100',
            'positions.*.notizen'      => 'nullable|string|max:1000',
            'positions.*.produkt_id'   => 'nullable|integer|exists:products,id',
        ]);

        $auftrag = DB::transaction(function () use ($validated, $istKleinunternehmer, $tenant) {
            $kundeName = $validated['kunde_firma'] ?? $validated['kunde_name'] ?? __('billing.unknown_customer');
            $bezeichnung = $kundeName . ' – ' . now()->format('d.m.Y H:i');

            $auftrag = RechnungAuftrag::create([
                'tenant_id'         => $tenant->id,
                'bezeichnung'       => $bezeichnung,
                'typ'               => $validated['typ'],
                'customer_id'       => $validated['customer_id'] ?? null,
                'kunde_name'        => $validated['kunde_name'] ?? null,
                'kunde_firma'       => $validated['kunde_firma'] ?? null,
                'kunde_email'       => $validated['kunde_email'] ?? null,
                'kunde_strasse'     => $validated['kunde_strasse'] ?? null,
                'kunde_plz'         => $validated['kunde_plz'] ?? null,
                'kunde_ort'         => $validated['kunde_ort'] ?? null,
                'kunde_land'        => $validated['kunde_land'] ?? 'DE',
                'kunde_steuernummer'=> $validated['kunde_steuernummer'] ?? null,
                'intervall'         => $validated['intervall'] ?? null,
                'faelligkeit_tage'  => $validated['faelligkeit_tage'],
                'notizen'           => $validated['notizen'] ?? null,
                'startdatum'        => $validated['startdatum'],
                'enddatum'          => $validated['enddatum'] ?? null,
                'naechste_erstellung' => $validated['startdatum'],
                'ist_kleinunternehmer' => $istKleinunternehmer,
            ]);

            foreach ($validated['positions'] as $i => $pos) {
                $auftrag->positions()->create([
                    'position'     => $i + 1,
                    'beschreibung' => $pos['beschreibung'],
                    'menge'        => $pos['menge'],
                    'einheit'      => OrderUnit::normalize($pos['einheit'] ?? null)->value,
                    'einzelpreis'  => $pos['einzelpreis'],
                    'steuersatz'   => $istKleinunternehmer ? 0 : $pos['steuersatz'],
                    'rabatt'       => $pos['rabatt'] ?? 0,
                    'notizen'      => $pos['notizen'] ?? null,
                    'produkt_id'   => $pos['produkt_id'] ?? null,
                ]);
            }

            app(OrderServiceActionService::class)->createForOrder($auftrag, $auftrag->startdatum->toDateString());

            return $auftrag;
        });

        return redirect()
            ->route('auftraege.show', $auftrag)
            ->with('success', __('billing.order_created', ['number' => $auftrag->auftragsnummer]));
    }

    public function show(int $auftragId)
    {
        $auftrag = $this->auftrag($auftragId);
        $auftrag->load(['positions', 'rechnungen', 'customer']);

        return view('rechnungen.auftraege.show', compact('auftrag'));
    }

    public function pdf(int $auftragId)
    {
        $auftrag = $this->auftrag($auftragId);
        $auftrag->load('positions');
        $tenant = auth()->user()->tenant;

        $html = $tenant->uses_custom_templates
            ? app(\App\Services\Billing\TemplateRenderer::class)->orderPdf($tenant, $auftrag)
            : view($auftrag->ist_kleinunternehmer ? 'rechnungen.auftraege.kleinunternehmer-pdf' : 'rechnungen.auftraege.pdf', [
                'auftrag'  => $auftrag,
                'tenant'   => $tenant,
                'positions' => $auftrag->positions,
            ])->render();

        $pdf = Pdf::loadHtml($html)
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true)
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'sans-serif')
            ->output();

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $auftrag->auftragsnummer . '.pdf"',
        ]);
    }

    public function sendEmail(Request $request, int $auftragId)
    {
        $auftrag = $this->auftrag($auftragId);
        $request->validate([
            'email' => 'required|email',
        ]);

        $tenant = auth()->user()->tenant;

        Mail::to($request->email)
            ->send(new \App\Mail\AuftragVersendetMail($auftrag, $tenant));

        return back()->with('success', __('billing.order_sent', ['email' => $request->email]));
    }

    public function edit(int $auftragId)
    {
        $auftrag = $this->auftrag($auftragId);
        $auftrag->load('positions');
        $customers = Customer::where('tenant_id', auth()->user()->tenant_id)
            ->orderBy('name')
            ->get();

        $tenant = auth()->user()->tenant;

        return view('rechnungen.auftraege.edit', compact('auftrag', 'customers', 'tenant'));
    }

    public function update(Request $request, int $auftragId)
    {
        $auftrag = $this->auftrag($auftragId);
        $validated = $request->validate([
            'typ'                => 'required|in:einmalig,wiederkehrend',
            'customer_id'        => 'nullable|exists:customers,id',
            'kunde_name'         => 'nullable|string|max:255',
            'kunde_firma'        => 'nullable|string|max:255',
            'kunde_email'        => 'nullable|email|max:255',
            'kunde_strasse'      => 'nullable|string|max:255',
            'kunde_plz'          => 'nullable|string|max:20',
            'kunde_ort'          => 'nullable|string|max:255',
            'kunde_land'         => 'nullable|string|size:2',
            'kunde_steuernummer' => 'nullable|string|max:50',
            'intervall'          => 'required_if:typ,wiederkehrend|nullable|in:woechentlich,monatlich,vierteljaehrlich,jaehrlich',
            'faelligkeit_tage'   => 'required|integer|min:0|max:365',
            'notizen'            => 'nullable|string',
            'startdatum'         => 'required|date',
            'enddatum'           => 'nullable|date|after_or_equal:startdatum',
            'aktiv'              => 'boolean',
            'positions'          => 'required|array|min:1',
            'positions.*.beschreibung' => 'required|string|max:255',
            'positions.*.menge'        => 'required|numeric|min:0.01',
            'positions.*.einheit'      => 'nullable|string|max:10',
            'positions.*.einzelpreis'  => 'required|numeric|min:0',
            'positions.*.steuersatz'   => 'required|numeric|min:0|max:100',
            'positions.*.rabatt'       => 'nullable|numeric|min:0|max:100',
            'positions.*.notizen'      => 'nullable|string|max:1000',
            'positions.*.produkt_id'   => 'nullable|integer|exists:products,id',
        ]);

        DB::transaction(function () use ($validated, $auftrag) {
            $auftrag->update([
                'typ'               => $validated['typ'],
                'customer_id'       => $validated['customer_id'] ?? null,
                'kunde_name'        => $validated['kunde_name'] ?? null,
                'kunde_firma'       => $validated['kunde_firma'] ?? null,
                'kunde_email'       => $validated['kunde_email'] ?? null,
                'kunde_strasse'     => $validated['kunde_strasse'] ?? null,
                'kunde_plz'         => $validated['kunde_plz'] ?? null,
                'kunde_ort'         => $validated['kunde_ort'] ?? null,
                'kunde_land'        => $validated['kunde_land'] ?? 'DE',
                'kunde_steuernummer'=> $validated['kunde_steuernummer'] ?? null,
                'intervall'         => $validated['intervall'] ?? null,
                'faelligkeit_tage'  => $validated['faelligkeit_tage'],
                'notizen'           => $validated['notizen'] ?? null,
                'startdatum'        => $validated['startdatum'],
                'enddatum'          => $validated['enddatum'] ?? null,
                'aktiv'             => $validated['aktiv'] ?? $auftrag->aktiv,
            ]);

            $auftrag->positions()->delete();

            foreach ($validated['positions'] as $i => $pos) {
                $auftrag->positions()->create([
                    'position'     => $i + 1,
                    'beschreibung' => $pos['beschreibung'],
                    'menge'        => $pos['menge'],
                    'einheit'      => OrderUnit::normalize($pos['einheit'] ?? null)->value,
                    'einzelpreis'  => $pos['einzelpreis'],
                    'steuersatz'   => $auftrag->ist_kleinunternehmer ? 0 : $pos['steuersatz'],
                    'rabatt'       => $pos['rabatt'] ?? 0,
                    'notizen'      => $pos['notizen'] ?? null,
                    'produkt_id'   => $pos['produkt_id'] ?? null,
                ]);
            }
        });

        return redirect()
            ->route('auftraege.show', $auftrag)
            ->with('success', __('billing.order_updated'));
    }

    public function destroy(int $auftragId)
    {
        $auftrag = $this->auftrag($auftragId);
        $auftrag->delete();

        return redirect()
            ->route('auftraege.index')
            ->with('success', __('billing.order_deleted'));
    }

    // ── Sofort erstellen ─────────────────────────────────────

    public function erstelleJetzt(int $auftragId)
    {
        $auftrag = $this->auftrag($auftragId);

        if ($auftrag->rechnungen()->where('status', '!=', Rechnung::STATUS_STORNIERT)->exists()) {
            return back()->with('error', __('billing.existing_invoice'));
        }

        $rechnung = $auftrag->erstelleRechnung();

        if (! $rechnung) {
            return redirect()
                ->route('auftraege.show', $auftrag)
                ->with('success', 'Servicejobs wurden erstellt. Die Abrechnung erfolgt nach Abschluss gesammelt.');
        }

        return redirect()
            ->route('rechnungen.show', $rechnung)
            ->with('success', __('billing.invoice_from_order_created', ['number' => $rechnung->rechnungsnummer]));
    }

    // ── Aktiv/Inaktiv schalten ──────────────────────────────

    public function toggle(int $auftragId)
    {
        $auftrag = $this->auftrag($auftragId);
        $auftrag->update(['aktiv' => !$auftrag->aktiv]);

        $status = $auftrag->aktiv ? __('billing.enabled') : __('billing.disabled');

        return back()->with('success', __('billing.order_toggled', ['status' => $status]));
    }

    private function auftrag(int $auftragId): RechnungAuftrag
    {
        return RechnungAuftrag::on('tenant')
            ->withoutGlobalScope('tenant')
            ->whereKey($auftragId)
            ->firstOrFail();
    }
}
