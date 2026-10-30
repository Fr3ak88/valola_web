<?php

namespace App\Http\Controllers\Fba;

use App\Http\Controllers\Controller;
use App\Jobs\CreateInboundPlanJob;
use App\Jobs\PollShipmentStatusJob;
use App\Jobs\RegisterFbaShipmentJob;
use App\Models\Fba\AmazonAccount;
use App\Models\Fba\FbaShipment;
use App\Models\Fba\FbaShipmentCarton;
use App\Models\Fba\FbaShipmentItem;
use App\Models\Fba\FbaShipmentPallet;
use App\Models\Fba\FbaShipmentTransportationOption;
use App\Services\Fba\FbaInboundServiceInterface;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class FbaShipmentController extends Controller
{
    public function __construct(
        private readonly FbaInboundServiceInterface $fbaService
    ) {}

    private function assertOwnShipment(FbaShipment $shipment): void
    {
        abort_unless(
            (int) $shipment->tenant_id === (int) Auth::user()->tenant_id,
            404,
        );
    }

    public function index()
    {
        $shipments = FbaShipment::with('amazonAccount')->where('tenant_id', Auth::user()->tenant_id)->latest()->get();

        $user = Auth::user();
        $tenant = $user->tenant;
        $jtlUmlagerungen = [];
        $jtlStatus = null;

        if ($tenant->jtl_host) {
            $originalJtlConfig = config('database.connections.jtl');

            config([
                'database.connections.jtl.driver' => 'sqlsrv',
                'database.connections.jtl.host' => $tenant->jtl_host,
                'database.connections.jtl.port' => $tenant->jtl_port,
                'database.connections.jtl.database' => $tenant->jtl_database,
                'database.connections.jtl.username' => $tenant->jtl_username,
                'database.connections.jtl.password' => Crypt::decryptString($tenant->jtl_password),
                'database.connections.jtl.encrypt' => 'no',
                'database.connections.jtl.trust_server_certificate' => 'true',
            ]);

            try {
                $jtlUmlagerungen = DB::connection('jtl')->select("
                    SELECT
                        a.dErstellt AS Datum,
                        a.cAuftragsNr AS Umlagerung,
                        CASE
                            WHEN az.nStatus = 1 THEN 'offen'
                            WHEN az.nStatus = 3 THEN 'Abgeschlossen'
                            ELSE CAST(az.nStatus AS VARCHAR(50))
                        END AS Status
                    FROM verkauf.tauftrag AS a
                        JOIN tUmlagerung AS AZ ON AZ.kBestellung = a.kAuftrag
                    WHERE AZ.kZielLager IN (2,4)
                    AND AZ.nStatus = 1
                    ORDER BY a.dErstellt DESC
                ");
                $jtlStatus = 'connected';
            } catch (\Exception $e) {
                $jtlStatus = 'error: '.$e->getMessage();
            } finally {
                config(['database.connections.jtl' => $originalJtlConfig]);
                DB::purge('jtl');
            }
        }

        $alle = collect();

        foreach ($shipments as $s) {
            $alle->push([
                'source' => 'app',
                'ref' => $s->internal_ref,
                'date' => $s->created_at,
                'account' => $s->amazonAccount->name ?? '—',
                'items' => $s->items->count(),
                'units' => $s->items->sum('quantity'),
                'status' => $s->status,
                'status_label' => match ($s->status) {
                    FbaShipment::STATUS_DRAFT => 'Entwurf',
                    FbaShipment::STATUS_PLAN_CREATING => 'Plan wird erstellt',
                    FbaShipment::STATUS_PLAN_READY => 'Plan bereit',
                    FbaShipment::STATUS_PLACEMENT_CONFIRMED => 'Placement bestätigt',
                    FbaShipment::STATUS_TRANSPORTATION_OPTIONS => 'Transport-Optionen bereit',
                    FbaShipment::STATUS_TRANSPORTATION_CONFIRMED => 'Transport bestätigt',
                    FbaShipment::STATUS_REGISTERED => 'Angemeldet',
                    FbaShipment::STATUS_LABEL_READY => 'Etikett bereit',
                    FbaShipment::STATUS_SHIPPED => 'Versendet',
                    FbaShipment::STATUS_COMPLETED => 'Abgeschlossen',
                    FbaShipment::STATUS_ERROR => 'Fehler',
                    'cancelled' => 'Storniert',
                    default => $s->status,
                },
                'id' => $s->id,
            ]);
        }

        $importedJtlRefs = FbaShipment::where('tenant_id', Auth::user()->tenant_id)->whereNotNull('jtl_ref')
            ->pluck('jtl_ref')
            ->toArray();

        foreach ($jtlUmlagerungen as $j) {
            if (in_array($j->Umlagerung, $importedJtlRefs)) {
                continue;
            }

            $alle->push([
                'source' => 'jtl',
                'ref' => $j->Umlagerung,
                'date' => Carbon::parse($j->Datum),
                'account' => 'JTL-Wawi',
                'items' => null,
                'units' => null,
                'status' => $j->Status === 'Abgeschlossen' ? 'completed' : 'open',
                'status_label' => $j->Status,
                'id' => null,
            ]);
        }

        $alle = $alle->sortByDesc('date')->values();

        return view('fba-shipments.index', compact('alle', 'jtlStatus', 'importedJtlRefs'));
    }

    public function create()
    {
        $accounts = AmazonAccount::where('active', true)
            ->where('tenant_id', Auth::user()->tenant_id)
            ->get();

        return view('fba-shipments.create', compact('accounts'));
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'amazon_account_id' => [
                'nullable',
                Rule::exists('amazon_accounts', 'id')
                    ->where(fn ($query) => $query
                        ->where('tenant_id', $user->tenant_id)
                        ->where('active', true)),
            ],
            'source_warehouse' => 'required|string',
            'marketplace_id' => 'required|string',
            'ship_from_phone' => 'required|string',
            'ship_from_name' => 'nullable|string',
            'ship_from_address' => 'nullable|string',
            'ship_from_city' => 'nullable|string',
            'ship_from_zip' => 'nullable|string',
            'ship_from_country' => 'nullable|string|max:2',
            'packaging_type' => 'required|in:small_parcel,ltl',
            'items' => 'required|array|min:1',
            'items.*.sku' => 'required|string',
            'items.*.name' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.prep_instruction' => 'nullable|string',
            'items.*.prep_category' => 'nullable|string',
            'items.*.prep_owner' => 'nullable|string',
            'items.*.label_owner' => 'nullable|string',
        ]);

        $shipment = DB::transaction(function () use ($validated, $user) {
            $shipment = FbaShipment::create([
                'amazon_account_id' => $validated['amazon_account_id'],
                'source_warehouse' => $validated['source_warehouse'],
                'marketplace_id' => $validated['marketplace_id'],
                'ship_from_phone' => $validated['ship_from_phone'],
                'ship_from_name' => $validated['ship_from_name'] ?? $user->name,
                'ship_from_address' => $validated['ship_from_address'] ?? '',
                'ship_from_city' => $validated['ship_from_city'] ?? '',
                'ship_from_zip' => $validated['ship_from_zip'] ?? '',
                'ship_from_country' => $validated['ship_from_country'] ?? 'DE',
                'packaging_type' => $validated['packaging_type'],
                'status' => FbaShipment::STATUS_DRAFT,
            ]);

            foreach ($validated['items'] as $item) {
                $shipment->items()->create([
                    'sku' => $item['sku'],
                    'name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'prep_instruction' => $item['prep_instruction'] ?? null,
                    'prep_category' => $item['prep_category'] ?? null,
                    'prep_owner' => $item['prep_owner'] ?? null,
                    'label_owner' => $item['label_owner'] ?? null,
                ]);
            }

            return $shipment;
        });

        return redirect()
            ->route('fba-shipments.show', $shipment)
            ->with('success', 'Umlagerung angelegt: '.$shipment->internal_ref);
    }

    public function show(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);

        $fbaShipment->load('items', 'splits', 'amazonAccount', 'cartons', 'pallets');

        return view('fba-shipments.show', ['shipment' => $fbaShipment]);
    }

    // ── Plan-Actions ─────────────────────────────────────────

    public function update(Request $request, FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);
        abort_unless($fbaShipment->isEditable(), 422, 'Umlagerung kann nicht mehr bearbeitet werden.');

        $validated = $request->validate([
            'ship_from_name' => 'required|string|max:255',
            'ship_from_address' => 'required|string|max:255',
            'ship_from_city' => 'required|string|max:255',
            'ship_from_zip' => 'required|string|max:20',
            'ship_from_country' => 'required|string|size:2',
            'ship_from_phone' => 'required|string|max:50',
        ]);

        $fbaShipment->update($validated);

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', 'Versandadresse aktualisiert.');
    }

    public function createPlan(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);
        abort_if(! $fbaShipment->isDraft(), 422, 'Plan kann nur im Status Entwurf erstellt werden.');

        CreateInboundPlanJob::dispatch($fbaShipment->tenant_id, $fbaShipment->id);

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', 'Anlieferungsplan wird erstellt…');
    }

    public function register(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);
        abort_unless(
            in_array($fbaShipment->status, [
                FbaShipment::STATUS_PLAN_READY,
                FbaShipment::STATUS_PLACEMENT_CONFIRMED,
                FbaShipment::STATUS_TRANSPORTATION_CONFIRMED,
            ], true),
            422,
            'Registrierung ist nur mit Status "Plan bereit", "Placement bestätigt" oder "Transport bestätigt" möglich.'
        );

        RegisterFbaShipmentJob::dispatch($fbaShipment->tenant_id, $fbaShipment->id);

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', 'Registrierung bei Amazon gestartet…');
    }

    public function cancel(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);
        abort_unless(in_array($fbaShipment->status, [
            FbaShipment::STATUS_PLAN_CREATING,
            FbaShipment::STATUS_PLAN_READY,
            FbaShipment::STATUS_PLACEMENT_CONFIRMED,
            FbaShipment::STATUS_TRANSPORTATION_OPTIONS,
            FbaShipment::STATUS_TRANSPORTATION_CONFIRMED,
        ], true), 422, 'Nur aktive Pläne können storniert werden.');

        try {
            $this->fbaService->cancelPlan($fbaShipment);

            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('success', 'Anlieferung bei Amazon und lokal storniert.');
        } catch (\Throwable $e) {
            Log::warning('Storno fehlgeschlagen', [
                'shipment_id' => $fbaShipment->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', 'Storno fehlgeschlagen: '.$e->getMessage());
        }
    }

    // ── Carton-Handling ──────────────────────────────────────

    public function storeCarton(Request $request, FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);
        abort_if(! $fbaShipment->isDraft() && ! $fbaShipment->isPlanReady(), 422,
            'Kartons können nur im Status Entwurf oder Plan bereit hinzugefügt werden.');

        $rules = [
            'carton_id' => 'required|string',
            'weight_unit' => 'nullable|in:KG,LB',
            'dimension_unit' => 'nullable|in:CM,INCH',
            'contents_json' => 'required|string',
        ];

        if ($fbaShipment->packaging_type === 'small_parcel') {
            $rules['weight_value'] = 'required|numeric|min:0.1';
            $rules['length'] = 'required|numeric|min:1';
            $rules['width'] = 'required|numeric|min:1';
            $rules['height'] = 'required|numeric|min:1';
        } else {
            $rules['weight_value'] = 'nullable|numeric|min:0';
            $rules['length'] = 'nullable|numeric|min:0';
            $rules['width'] = 'nullable|numeric|min:0';
            $rules['height'] = 'nullable|numeric|min:0';
        }

        $validated = $request->validate($rules);

        $contents = json_decode($validated['contents_json'], true);
        if (! is_array($contents)) {
            return redirect()->route('fba-shipments.show', $fbaShipment)
                ->with('error', 'Inhalte müssen gültiges JSON sein.');
        }

        FbaShipmentCarton::updateOrCreate(
            ['fba_shipment_id' => $fbaShipment->id, 'carton_id' => $validated['carton_id']],
            [
                'weight_value' => $validated['weight_value'] ?? null,
                'weight_unit' => $validated['weight_unit'] ?? 'KG',
                'length' => $validated['length'] ?? null,
                'width' => $validated['width'] ?? null,
                'height' => $validated['height'] ?? null,
                'dimension_unit' => $validated['dimension_unit'] ?? 'CM',
                'contents' => $contents,
            ]
        );

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', 'Karton '.$validated['carton_id'].' gespeichert.');
    }

    public function destroyCarton(FbaShipment $fbaShipment, FbaShipmentCarton $carton)
    {
        $this->assertOwnShipment($fbaShipment);
        abort_if($carton->fba_shipment_id !== $fbaShipment->id, 404);

        $carton->delete();

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', 'Karton gelöscht.');
    }

    // ── Pallet-Handling ──────────────────────────────────────

    public function storePallet(Request $request, FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);
        abort_if(! $fbaShipment->isDraft() && ! $fbaShipment->isPlanReady(), 422,
            'Paletten können nur im Status Entwurf oder Plan bereit hinzugefügt werden.');

        $validated = $request->validate([
            'pallet_id' => 'required|string',
            'weight_value' => 'nullable|numeric|min:0',
            'weight_unit' => 'nullable|in:KG,LB',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'dimension_unit' => 'nullable|in:CM,INCH',
            'is_stacked' => 'nullable|boolean',
            'carton_ids' => 'nullable|string',
        ]);

        $cartonIds = null;
        if (! empty($validated['carton_ids'])) {
            $cartonIds = json_decode($validated['carton_ids'], true);
        }

        FbaShipmentPallet::updateOrCreate(
            ['fba_shipment_id' => $fbaShipment->id, 'pallet_id' => $validated['pallet_id']],
            [
                'weight_value' => $validated['weight_value'] ?? null,
                'weight_unit' => $validated['weight_unit'] ?? 'KG',
                'length' => $validated['length'] ?? null,
                'width' => $validated['width'] ?? null,
                'height' => $validated['height'] ?? null,
                'dimension_unit' => $validated['dimension_unit'] ?? 'CM',
                'is_stacked' => $validated['is_stacked'] ?? false,
                'carton_ids' => $cartonIds,
            ]
        );

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', 'Palette '.$validated['pallet_id'].' gespeichert.');
    }

    public function destroyPallet(FbaShipment $fbaShipment, FbaShipmentPallet $pallet)
    {
        $this->assertOwnShipment($fbaShipment);
        abort_if($pallet->fba_shipment_id !== $fbaShipment->id, 404);

        $pallet->delete();

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', 'Palette gelöscht.');
    }

    // ── Labels ───────────────────────────────────────────────

    public function labels(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);
        abort_unless(
            in_array($fbaShipment->status, [
                FbaShipment::STATUS_TRANSPORTATION_CONFIRMED,
                FbaShipment::STATUS_REGISTERED,
                FbaShipment::STATUS_LABEL_READY,
            ], true),
            422,
            'Labels können erst nach bestätigter Transportoption generiert werden.'
        );

        try {
            $results = $this->fbaService->generateLabels($fbaShipment);

            return view('fba-shipments.labels', [
                'shipment' => $fbaShipment,
                'labels' => $results,
            ]);
        } catch (\Throwable $e) {
            return redirect()->route('fba-shipments.show', $fbaShipment)
                ->with('error', 'Labels fehlgeschlagen: '.$e->getMessage());
        }
    }

    public function downloadLabel(FbaShipment $fbaShipment, string $filename)
    {
        $this->assertOwnShipment($fbaShipment);

        $tenantId = $fbaShipment->amazonAccount->tenant_id ?? 'default';
        $planId = $fbaShipment->inbound_plan_id;
        $path = storage_path("app/tenant_{$tenantId}/fba_labels/{$planId}/{$filename}");

        abort_unless(file_exists($path), 404, 'Label-Datei nicht gefunden.');

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    // ── Status Polling ───────────────────────────────────────

    public function checkStatus(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);

        PollShipmentStatusJob::dispatch($fbaShipment->tenant_id, $fbaShipment->id);

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', 'Status-Abfrage gestartet…');
    }

    public function retry(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);

        if ($fbaShipment->inbound_plan_id) {
            try {
                $this->fbaService->cancelPlan($fbaShipment);
            } catch (\Throwable $e) {
                Log::error('Retry abgebrochen: alter Amazon-Plan konnte nicht storniert werden', [
                    'shipment_id' => $fbaShipment->id,
                    'plan_id' => $fbaShipment->inbound_plan_id,
                    'error' => $e->getMessage(),
                ]);

                return redirect()
                    ->route('fba-shipments.show', $fbaShipment)
                    ->with('error', __('logistics.fba.retry_cancel_failed'));
            }
        }

        $fbaShipment->update([
            'error_message' => null,
            'status' => FbaShipment::STATUS_DRAFT,
            'inbound_plan_id' => null,
            'placement_option_id' => null,
            'shipment_ids' => null,
            'placement_confirmed_at' => null,
        ]);

        $fbaShipment->splits()->delete();
        $fbaShipment->transportationOptions()->delete();

        CreateInboundPlanJob::dispatch($fbaShipment->tenant_id, $fbaShipment->id);

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', __('logistics.fba.retrying'));
    }

    public function retryRegister(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);
        abort_if(! $fbaShipment->hasError(), 422, __('logistics.fba.retry_register_only_error'));

        if (! $fbaShipment->inbound_plan_id || ! $fbaShipment->placement_option_id || empty($fbaShipment->shipment_ids)) {
            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', __('logistics.fba.plan_data_missing'));
        }

        RegisterFbaShipmentJob::dispatch($fbaShipment->tenant_id, $fbaShipment->id);

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', __('logistics.fba.retrying_registration'));
    }

    public function resetToDraft(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);

        try {
            if ($fbaShipment->inbound_plan_id) {
                $this->fbaService->cancelPlan($fbaShipment);
            }
        } catch (\Throwable $e) {
            Log::warning('Amazon-Plan konnte nicht storniert werden vor Reset', [
                'shipment_id' => $fbaShipment->id,
                'plan_id' => $fbaShipment->inbound_plan_id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', __('logistics.fba.reset_failed', ['error' => $e->getMessage()]));
        }

        $fbaShipment->update([
            'status' => FbaShipment::STATUS_DRAFT,
            'inbound_plan_id' => null,
            'placement_option_id' => null,
            'shipment_ids' => null,
            'placement_confirmed_at' => null,
            'error_message' => null,
        ]);

        $fbaShipment->splits()->delete();
        $fbaShipment->transportationOptions()->delete();

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', __('logistics.fba.reset_to_draft'));
    }

    public function updateAccount(Request $request, FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);

        $request->validate([
            'amazon_account_id' => 'required|exists:amazon_accounts,id',
        ]);

        $account = AmazonAccount::where('id', $request->amazon_account_id)
            ->where('tenant_id', Auth::user()->tenant_id)
            ->first();

        if (! $account) {
            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', __('logistics.fba.account_not_owned'));
        }

        $fbaShipment->update(['amazon_account_id' => $request->amazon_account_id]);

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', __('logistics.fba.account_assigned'));
    }

    // ── Plan-Listing & Details ──────────────────────────────

    public function listPlans(Request $request)
    {
        $marketplaceId = $request->query('marketplace_id', 'A1PA6795UKMFR9');
        $filters = $request->only(['createdAfter', 'createdBefore', 'status']);

        try {
            $plans = $this->fbaService->listInboundPlans($marketplaceId, $filters);
        } catch (\Throwable $e) {
            $plans = [];
        }

        return view('fba-shipments.plans', [
            'plans' => $plans,
            'marketplaceId' => $marketplaceId,
        ]);
    }

    public function planDetail(string $planId)
    {
        $localShipment = FbaShipment::where('tenant_id', Auth::user()->tenant_id)
            ->where('inbound_plan_id', $planId)
            ->first();

        $plan = $this->fbaService->getInboundPlan($planId);

        $shipmentItems = [];
        foreach ($plan['shipments'] ?? [] as $shipment) {
            $sid = $shipment['shipmentId'] ?? null;
            if ($sid) {
                try {
                    $shipmentItems[$sid] = $this->fbaService->listShipmentItems($planId, $sid);
                } catch (\Throwable $e) {
                    $shipmentItems[$sid] = [];
                }
            }
        }

        return view('fba-shipments.plan-detail', [
            'plan' => $plan,
            'shipmentItems' => $shipmentItems,
            'localShipment' => $localShipment,
        ]);
    }

    // ── Shipment-Name ändern ────────────────────────────────

    public function updateShipmentName(Request $request, FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $shipmentIds = is_array($fbaShipment->shipment_ids)
            ? $fbaShipment->shipment_ids
            : json_decode($fbaShipment->shipment_ids ?: '[]', true);

        $amazonShipmentId = $shipmentIds[0] ?? null;

        if (! $amazonShipmentId) {
            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', __('logistics.fba.shipment_id_missing'));
        }

        try {
            if ($fbaShipment->inbound_plan_id) {
                $this->fbaService->updateShipmentName(
                    $fbaShipment->inbound_plan_id,
                    $amazonShipmentId,
                    $validated['name']
                );
            }

            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('success', __('logistics.fba.shipment_name_updated', ['name' => $validated['name']]));
        } catch (\Throwable $e) {
            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', __('logistics.fba.shipment_name_update_failed', ['error' => $e->getMessage()]));
        }
    }

    // ── Shipment Items von Amazon ────────────────────────────

    public function amazonItems(Request $request, FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);

        $shipmentId = $request->query('shipment_id');

        if (! $fbaShipment->inbound_plan_id || ! $shipmentId) {
            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', __('logistics.fba.plan_or_shipment_id_missing'));
        }

        $items = $this->fbaService->listShipmentItems($fbaShipment->inbound_plan_id, $shipmentId);

        return view('fba-shipments.amazon-items', [
            'shipment' => $fbaShipment,
            'items' => $items,
        ]);
    }

    // ── Transportation Options (Carrier-Auswahl) ──────────────

    public function prepareTransportationOptions(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);

        abort_unless(in_array($fbaShipment->status, [
            FbaShipment::STATUS_PLACEMENT_CONFIRMED,
            FbaShipment::STATUS_PLAN_READY,
        ], true), 422, __('logistics.fba.placement_required'));

        try {
            $this->fbaService->prepareTransportationOptions($fbaShipment);

            return redirect()
                ->route('fba-shipments.transportation-options', $fbaShipment)
                ->with('success', __('logistics.fba.transport_options_ready'));
        } catch (\Throwable $e) {
            Log::error('Transportation Options konnten nicht generiert werden', [
                'shipment_id' => $fbaShipment->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', __('logistics.fba.transport_options_failed', ['error' => $e->getMessage()]));
        }
    }

    public function transportationOptions(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);

        if (
            ! $fbaShipment->inbound_plan_id ||
            empty($fbaShipment->shipment_ids)
        ) {
            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', __('logistics.fba.plan_or_shipment_missing'));
        }

        try {
            $optionsPerShipment = [];

            foreach ((array) $fbaShipment->shipment_ids as $amazonShipmentId) {
                $optionsPerShipment[$amazonShipmentId] =
                    $this->fbaService->getTransportationOptions(
                        $fbaShipment,
                        $amazonShipmentId,
                    );
            }

            return view('fba-shipments.transportation-options', [
                'shipment' => $fbaShipment,
                'optionsPerShipment' => $optionsPerShipment,
            ]);
        } catch (\Throwable $e) {
            Log::error('Transportation Options konnten nicht geladen werden', [
                'shipment_id' => $fbaShipment->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', __('logistics.fba.transport_options_load_failed'));
        }
    }

    public function selectTransportationOption(Request $request, FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);

        $validated = $request->validate([
            'shipment_id' => 'required|string',
            'transportation_option_id' => 'required|string',
            'shipment_type' => 'nullable|string|in:PCP,NON_PCP',
            'carrier_name' => 'nullable|string',
            'carrier_id' => 'nullable|string',
            'shipping_mode' => 'nullable|string',
            'shipping_solution' => 'nullable|string',
        ]);

        $shipmentIds = collect((array) $fbaShipment->shipment_ids);

        abort_unless(
            $shipmentIds->contains($validated['shipment_id']),
            422,
            __('logistics.fba.shipment_not_part_of_transfer')
        );

        try {
            $this->fbaService->confirmTransportationOption(
                $fbaShipment,
                $validated['shipment_id'],
                $validated['transportation_option_id'],
            );

            FbaShipmentTransportationOption::updateOrCreate(
                [
                    'fba_shipment_id' => $fbaShipment->id,
                    'amazon_shipment_id' => $validated['shipment_id'],
                    'transportation_option_id' => $validated['transportation_option_id'],
                ],
                [
                    'carrier_name' => $validated['carrier_name'],
                    'carrier_id' => $validated['carrier_id'],
                    'shipment_type' => $validated['shipment_type'],
                    'shipping_mode' => $validated['shipping_mode'],
                    'shipping_solution' => $validated['shipping_solution'],
                    'confirmed_at' => now(),
                ]
            );

            $allConfirmed = $shipmentIds->every(
                fn ($sid) => FbaShipmentTransportationOption::where('fba_shipment_id', $fbaShipment->id)
                    ->where('amazon_shipment_id', $sid)
                    ->whereNotNull('confirmed_at')
                    ->exists()
            );

            if ($allConfirmed) {
                $fbaShipment->update([
                    'status' => FbaShipment::STATUS_TRANSPORTATION_CONFIRMED,
                ]);
            }

            $msg = $validated['shipment_type'] === 'PCP'
                ? __('logistics.fba.pcp_option_confirmed')
                : __('logistics.fba.transport_option_confirmed');

            if (! $allConfirmed) {
                $remaining = $shipmentIds->filter(
                    fn ($sid) => ! FbaShipmentTransportationOption::where('fba_shipment_id', $fbaShipment->id)
                        ->where('amazon_shipment_id', $sid)
                        ->whereNotNull('confirmed_at')
                        ->exists()
                )->count();

                $msg .= ' ('.__('logistics.fba.shipments_remaining', ['count' => $remaining]).')';
            }

            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', __('logistics.fba.transport_option_failed', ['error' => $e->getMessage()]));
        }
    }

    // ── Item-Handling ────────────────────────────────────────

    public function updateItem(Request $request, FbaShipment $fbaShipment, FbaShipmentItem $fbaShipmentItem)
    {
        $this->assertOwnShipment($fbaShipment);
        abort_if($fbaShipmentItem->fba_shipment_id !== $fbaShipment->id, 404);

        if ($fbaShipment->isRegisteredOrLater()) {
            abort(422, __('logistics.fba.items_locked'));
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'prep_instruction' => 'nullable|string',
            'prep_category' => 'nullable|string',
            'prep_owner' => 'nullable|string',
            'label_owner' => 'nullable|string',
        ]);

        $fbaShipmentItem->update($validated);

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', __('logistics.fba.items_updated'));
    }

    public function bulkUpdateItems(Request $request, FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);
        abort_if($fbaShipment->isRegisteredOrLater(), 422, __('logistics.fba.items_locked'));

        $items = json_decode($request->input('items_json'), true);

        if (! is_array($items)) {
            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', __('logistics.fba.no_data_received'));
        }

        foreach ($items as $itemData) {
            if (isset($itemData['id'])) {
                FbaShipmentItem::where('id', $itemData['id'])
                    ->where('fba_shipment_id', $fbaShipment->id)
                    ->update(array_filter([
                        'quantity' => $itemData['quantity'] ?? null,
                        'prep_instruction' => $itemData['prep_instruction'] ?? null,
                        'prep_category' => $itemData['prep_category'] ?? null,
                        'prep_owner' => $itemData['prep_owner'] ?? null,
                        'label_owner' => $itemData['label_owner'] ?? null,
                    ], fn ($v) => $v !== null));
            }
        }

        return redirect()
            ->route('fba-shipments.show', $fbaShipment)
            ->with('success', __('logistics.fba.items_updated'));
    }

    public function destroy(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);

        if (! $fbaShipment->isEditable()) {
            abort(422, __('logistics.fba.transfer_locked'));
        }

        try {
            if ($fbaShipment->inbound_plan_id) {
                $this->fbaService->cancelPlan($fbaShipment);
            }
        } catch (\Throwable $e) {
            Log::error('Amazon-Plan konnte nicht storniert werden vor Löschung', [
                'shipment_id' => $fbaShipment->id,
                'plan_id' => $fbaShipment->inbound_plan_id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('fba-shipments.show', $fbaShipment)
                ->with('error', __('logistics.fba.delete_cancelled'));
        }

        $fbaShipment->delete();

        return redirect()->route('fba-shipments.index')->with('success', __('logistics.fba.transfer_deleted'));
    }

    // ── JTL-Import ───────────────────────────────────────────

    public function importJtl(Request $request)
    {
        $request->validate([
            'jtl_ref' => 'required|string',
            'jtl_datum' => 'required|date',
        ]);

        $user = Auth::user();
        $tenant = $user->tenant;

        if (! $tenant->jtl_host) {
            return redirect()->route('fba-shipments.index')
                ->with('error', __('logistics.fba.jtl_not_connected'));
        }

        $exists = FbaShipment::where('tenant_id', $user->tenant_id)
            ->where('jtl_ref', $request->jtl_ref)
            ->exists();
        if ($exists) {
            return redirect()->route('fba-shipments.index')
                ->with('error', __('logistics.fba.transfer_already_imported', ['reference' => $request->jtl_ref]));
        }

        $defaultAccount = AmazonAccount::where('active', true)
            ->where('tenant_id', $user->tenant_id)
            ->first();

        config([
            'database.connections.jtl.driver' => 'sqlsrv',
            'database.connections.jtl.host' => $tenant->jtl_host,
            'database.connections.jtl.port' => $tenant->jtl_port,
            'database.connections.jtl.database' => $tenant->jtl_database,
            'database.connections.jtl.username' => $tenant->jtl_username,
            'database.connections.jtl.password' => Crypt::decryptString($tenant->jtl_password),
            'database.connections.jtl.encrypt' => 'no',
            'database.connections.jtl.trust_server_certificate' => 'true',
        ]);

        try {
            $order = DB::connection('jtl')->select('
                SELECT TOP 1
                    a.kAuftrag,
                    a.cAuftragsNr,
                    a.dErstellt
                FROM verkauf.tauftrag AS a
                WHERE a.cAuftragsNr = ?
            ', [$request->jtl_ref]);

            if (empty($order)) {
                return redirect()->route('fba-shipments.index')
                    ->with('error', __('logistics.fba.jtl_order_not_found', ['reference' => $request->jtl_ref]));
            }

            $positions = DB::connection('jtl')->select('
                SELECT
                    AM.csellersku AS sku,
                    AP.cName AS name,
                    CAST(SUM(AP.fAnzahl) AS INT) AS quantity
                FROM Verkauf.tauftrag AS A
                JOIN Verkauf.tAuftragPosition AS AP ON A.kAuftrag = AP.kAuftrag
                JOIN tUmlagerungPos AS AM ON AP.kAuftragPosition = AM.kAuftragPosition
                WHERE A.cAuftragsNr = ?
                GROUP BY AM.csellersku, AP.cName, AP.fAnzahl
                ORDER BY AM.csellersku
            ', [$request->jtl_ref]);

            if (empty($positions)) {
                return redirect()->route('fba-shipments.index')
                    ->with('error', __('logistics.fba.jtl_items_not_found', ['reference' => $request->jtl_ref]));
            }

            $address = DB::connection('jtl')->select('
                    SELECT TOP 1
                        w.cEmpfaengerFirma        AS company,
                        w.cAnsprechpartnerVorname AS firstname,
                        w.cAnsprechpartnerName    AS lastname,
                        w.cStrasse                AS street,
                        w.cPLZ                    AS zip,
                        w.cOrt                    AS city,
                        w.cAnsprechpartnerTel     AS phone

                    FROM Verkauf.tAuftragAdresse a
                    JOIN tUmlagerung AS u ON a.kAuftrag = u.kBestellung
                    JOIN tWarenLager AS w ON w.kWarenLager = u.kQuellLager
                    JOIN Verkauf.tAuftrag AS aa ON a.kauftrag = aa.kauftrag
                    WHERE aa.cauftragsnr = ?
            ', [$request->jtl_ref]);

            $addr = $address[0] ?? null;
            $phone = $addr?->phone ?? '';
            $street = $addr?->street ?? '';
            $city = $addr?->city ?? '';
            $zip = $addr?->zip ?? '';
            $country = 'DE';
            $name = trim(($addr?->company ?? '').' '.($addr?->firstname ?? '').' '.($addr?->lastname ?? ''));
            $name = $name ?: $user->name;

            $shipment = \DB::transaction(function () use ($request, $positions, $defaultAccount, $name, $street, $city, $zip, $country, $phone) {
                $shipment = FbaShipment::create([
                    'amazon_account_id' => $defaultAccount?->id,
                    'source_warehouse' => 'JTL-Wawi',
                    'marketplace_id' => 'A1PA6795UKMFR9',
                    'internal_ref' => $request->jtl_ref,
                    'jtl_ref' => $request->jtl_ref,
                    'jtl_datum' => $request->jtl_datum,
                    'packaging_type' => 'small_parcel',
                    'status' => FbaShipment::STATUS_DRAFT,
                    'ship_from_name' => $name,
                    'ship_from_address' => $street,
                    'ship_from_city' => $city,
                    'ship_from_zip' => $zip,
                    'ship_from_country' => $country,
                    'ship_from_phone' => $phone,
                ]);

                foreach ($positions as $pos) {
                    $shipment->items()->create([
                        'sku' => $pos->sku,
                        'name' => $pos->name,
                        'quantity' => $pos->quantity,
                    ]);
                }

                return $shipment;
            });

            if ($shipment->amazon_account_id) {
                $msg = __('logistics.fba.jtl_imported_with_account', ['reference' => $request->jtl_ref, 'account' => $defaultAccount->name]);
            } else {
                $msg = __('logistics.fba.jtl_imported_draft', ['reference' => $request->jtl_ref]);
            }

            return redirect()
                ->route('fba-shipments.show', $shipment)
                ->with('success', $msg);

        } catch (\Exception $e) {
            return redirect()->route('fba-shipments.index')
                ->with('error', __('logistics.fba.jtl_error', ['error' => $e->getMessage()]));
        }
    }

    // ── Logs anzeigen ─────────────────────────────────────────

    public function logs(FbaShipment $fbaShipment)
    {
        $this->assertOwnShipment($fbaShipment);

        $logEntries = [];
        $logFile = storage_path('logs/laravel.log');

        if (file_exists($logFile)) {
            $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $lines = array_reverse($lines);

            $recent = array_slice($lines, 0, 500);
            $shipmentId = (string) $fbaShipment->id;

            foreach ($recent as $line) {
                if (str_contains($line, 'shipment_id":'.$shipmentId)
                    || str_contains($line, 'shipment_id": "'.$shipmentId.'"')
                    || str_contains($line, 'FBA Inbound Plan')
                    || str_contains($line, 'CreateInboundPlanJob')
                    || str_contains($line, 'inboundPlanId')
                ) {
                    $logEntries[] = $line;
                }
            }
        }

        $planRequest = null;
        $planFile = storage_path('logs/inbound-plan-request.json');
        if (file_exists($planFile)) {
            $planRequest = file_get_contents($planFile);
        }

        return view('fba-shipments.logs', [
            'shipment' => $fbaShipment,
            'logEntries' => array_reverse($logEntries),
            'planRequest' => $planRequest,
        ]);
    }
}
