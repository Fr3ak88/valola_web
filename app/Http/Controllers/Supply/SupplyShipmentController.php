<?php

namespace App\Http\Controllers\Supply;

use App\Http\Controllers\Controller;

use App\Integrations\Jtl\Services\JtlWawiApiService;
use App\Models\Supply\SupplyPurchaseOrder;
use App\Models\Supply\SupplyShipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class SupplyShipmentController extends Controller
{
    public function index()
    {
        $shipments = SupplyShipment::where('tenant_id', Auth::user()->tenant_id)
            ->withCount('purchaseOrders')
            ->latest()
            ->paginate(50);

        return view('supply.shipments.index', compact('shipments'));
    }

    public function create()
    {
        $purchaseOrders = SupplyPurchaseOrder::where('tenant_id', Auth::user()->tenant_id)
            ->whereNull('supply_shipment_id')
            ->latest('ordered_at')
            ->get();

        return view('supply.shipments.create', compact('purchaseOrders'));
    }

    public function selectPurchaseOrders(Request $request)
    {
        try {
            $purchaseOrders = $this->jtlPurchaseOrders($request);
        } catch (\Throwable $exception) {
            return back()->with('error', __('logistics.supply.orders_unavailable', ['error' => $exception->getMessage()]));
        }

        $assignedJtlIds = SupplyPurchaseOrder::where('tenant_id', $request->user()->tenant_id)
            ->whereNotNull('supply_shipment_id')
            ->pluck('jtl_id')
            ->all();
        $purchaseOrders = $purchaseOrders->reject(fn ($order) => in_array((string) $order->id, $assignedJtlIds, true));

        return view('supply.shipments.select-purchase-orders', compact('purchaseOrders'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'freight_number' => 'nullable|string|max:255',
            'expected_delivery_date' => 'nullable|date',
            'purchase_order_ids' => 'required|array|min:1',
            'purchase_order_ids.*' => 'integer',
        ]);

        $tenantId = $request->user()->tenant_id;
        $purchaseOrders = SupplyPurchaseOrder::where('tenant_id', $tenantId)
            ->whereNull('supply_shipment_id')
            ->whereIn('id', $data['purchase_order_ids'])
            ->get();

        if ($purchaseOrders->count() !== count(array_unique($data['purchase_order_ids']))) {
            return back()->withInput()->with('error', __('logistics.supply.order_unavailable'));
        }

        $expectedDeliveryDate = $data['expected_delivery_date'] ?? $this->latestExpectedDeliveryDate($purchaseOrders);

        $shipment = DB::transaction(function () use ($data, $tenantId, $purchaseOrders, $expectedDeliveryDate) {
            $shipment = SupplyShipment::create([
                'tenant_id' => $tenantId,
                'freight_number' => $data['freight_number'] ?? null,
                'expected_delivery_date' => $expectedDeliveryDate,
            ]);

            $purchaseOrders->each->update(['supply_shipment_id' => $shipment->id]);

            return $shipment;
        });

        return redirect()->route('supply.shipments.show', $shipment)->with('success', __('logistics.supply.shipment_created'));
    }

    public function storeFromPurchaseOrders(Request $request)
    {
        $data = $request->validate([
            'purchase_order_ids' => 'required|array|min:1',
            'purchase_order_ids.*' => 'integer',
        ]);
        $ids = array_values(array_unique($data['purchase_order_ids']));
        $tenant = $request->user()->tenant;

        try {
            $orders = $this->jtlPurchaseOrders($request, $ids);
        } catch (\Throwable $exception) {
            return back()->with('error', __('logistics.supply.orders_unavailable', ['error' => $exception->getMessage()]));
        }

        if ($orders->count() !== count($ids)) {
            return back()->withInput()->with('error', 'Mindestens eine ausgewählte Bestellung ist nicht mehr in JTL-Wawi verfügbar. Bitte aktualisiere die Auswahl.');
        }
        $jtlIds = $orders->pluck('id')->map(fn ($id) => (string) $id)->all();
        $alreadyAssigned = SupplyPurchaseOrder::where('tenant_id', $tenant->id)
            ->whereIn('jtl_id', $jtlIds)
            ->whereNotNull('supply_shipment_id')
            ->exists();
        if ($alreadyAssigned) {
            return back()->with('error', 'Mindestens eine ausgewählte Bestellung ist bereits einer Verschiffung zugeordnet.');
        }

        $expectedDeliveryDate = $this->latestExpectedDeliveryDate($orders);

        $shipment = DB::transaction(function () use ($orders, $tenant, $expectedDeliveryDate) {
            $shipment = SupplyShipment::create([
                'tenant_id' => $tenant->id,
                'expected_delivery_date' => $expectedDeliveryDate,
            ]);

            foreach ($orders as $order) {
                SupplyPurchaseOrder::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'jtl_id' => (string) $order->id],
                    [
                        'supply_shipment_id' => $shipment->id,
                        'order_number' => $order->order_number,
                        'supplier_name' => $order->supplier_name,
                        'status' => $order->status,
                        'expected_delivery_date' => $order->expected_delivery_date,
                        'ordered_at' => $order->ordered_at,
                    ],
                );
            }

            return $shipment;
        });

        return redirect()->route('supply.shipments.show', $shipment)->with('success', __('logistics.supply.shipment_from_orders_created'));
    }

    public function show(int $shipmentId)
    {
        $shipment = SupplyShipment::on('tenant')
            ->where('tenant_id', Auth::user()->tenant_id)
            ->findOrFail($shipmentId);
        $shipment->load('purchaseOrders');

        return view('supply.shipments.show', compact('shipment'));
    }

    public function update(Request $request, SupplyShipment $shipment, JtlWawiApiService $jtl)
    {
        $this->assertOwnShipment($shipment);
        $data = $request->validate([
            'freight_number' => 'nullable|string|max:255',
            'container_number' => 'nullable|string|max:255',
            'expected_delivery_date' => 'nullable|date',
        ]);

        $newDate = $data['expected_delivery_date'] ?? null;
        $dateChanged = optional($shipment->expected_delivery_date)->toDateString() !== $newDate;
        $purchaseOrders = $shipment->purchaseOrders;

        if ($dateChanged && $newDate) {
            try {
                foreach ($purchaseOrders as $purchaseOrder) {
                    $jtl->updatePurchaseOrderDeliveryDate($purchaseOrder->jtl_id, $newDate);
                }
            } catch (\Throwable $exception) {
                return back()->withInput()->with('error', __('logistics.supply.delivery_transfer_failed', ['error' => $exception->getMessage()]));
            }
        }

        DB::transaction(function () use ($shipment, $data, $purchaseOrders, $dateChanged, $newDate) {
            $shipment->update($data);

            if ($dateChanged) {
                $purchaseOrders->each->update(['expected_delivery_date' => $newDate]);
            }
        });

        return back()->with('success', $dateChanged ? __('logistics.supply.shipment_updated_and_transferred') : __('logistics.supply.shipment_updated'));
    }

    private function assertOwnShipment(SupplyShipment $shipment): void
    {
        abort_unless((int) $shipment->tenant_id === (int) Auth::user()->tenant_id, 404);
    }

    private function latestExpectedDeliveryDate(iterable $purchaseOrders): ?string
    {
        return collect($purchaseOrders)
            ->pluck('expected_delivery_date')
            ->filter()
            ->map(fn ($date) => \Carbon\Carbon::parse($date)->toDateString())
            ->max();
    }

    private function jtlConnection(Request $request)
    {
        $tenant = $request->user()->tenant;

        if (! $tenant->jtl_host || ! $tenant->jtl_password) {
            throw new \RuntimeException(__('logistics.supply.jtl_not_configured'));
        }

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

        DB::purge('jtl');

        return DB::connection('jtl');
    }

    private function jtlPurchaseOrders(Request $request, array $ids = [])
    {
        $where = $ids
            ? ' WHERE a.kLieferantenBestellung IN (' . implode(',', array_fill(0, count($ids), '?')) . ')'
            : '';

        return collect($this->jtlConnection($request)->select(
            'SELECT
                a.kLieferantenBestellung AS id,
                a.dErstellt AS ordered_at,
                a.cEigeneBestellnummer AS order_number,
                b.cFirma AS supplier_name,
                CASE a.nStatus
                    WHEN 500 THEN \'Abgeschlossen\'
                    WHEN 0 THEN \'Offen\'
                    WHEN 5 THEN \'Freigegeben\'
                    WHEN 20 THEN \'In Bearbeitung\'
                    WHEN 30 THEN \'Teilgeliefert\'
                    ELSE \'Unbekannt\'
                END AS status,
                a.dLieferdatum AS expected_delivery_date
            FROM dbo.tLieferantenBestellung AS a
            JOIN dbo.tLieferant AS b ON a.kLieferant = b.kLieferant'
            . $where
            . ' ORDER BY a.dErstellt DESC',
            $ids,
        ));
    }
}
