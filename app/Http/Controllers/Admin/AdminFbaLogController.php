<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fba\FbaShipment;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Stancl\Tenancy\Database\DatabaseManager;

class AdminFbaLogController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));
        $shipments = collect();

        foreach (Tenant::query()->orderBy('company')->get() as $tenant) {
            try {
                $this->initializeTenant($tenant);

                $tenantShipments = FbaShipment::query()
                    ->when($search !== '', function ($query) use ($search) {
                        $query->where(function ($query) use ($search) {
                            $query->where('internal_ref', 'like', "%{$search}%")
                                ->orWhere('jtl_ref', 'like', "%{$search}%")
                                ->orWhere('inbound_plan_id', 'like', "%{$search}%");
                        });
                    })
                    ->latest()
                    ->limit(100)
                    ->get(['id', 'internal_ref', 'jtl_ref', 'inbound_plan_id', 'status', 'created_at'])
                    ->map(fn (FbaShipment $shipment) => compact('tenant', 'shipment'));

                $shipments = $shipments->concat($tenantShipments);
            } catch (\Throwable $exception) {
                report($exception);
            } finally {
                tenancy()->end();
            }
        }

        $shipments = $shipments
            ->sortByDesc(fn (array $entry) => $entry['shipment']->created_at)
            ->take(100)
            ->values();

        return view('admin.fba-logs.index', compact('search', 'shipments'));
    }

    public function show(Tenant $tenant, int $shipmentId)
    {
        try {
            $this->initializeTenant($tenant);
            $shipment = FbaShipment::findOrFail($shipmentId);

            return view('admin.fba-logs.show', [
                'tenant' => $tenant,
                'shipment' => $shipment,
                'logEntries' => $this->logEntriesFor($shipment),
            ]);
        } finally {
            tenancy()->end();
        }
    }

    private function initializeTenant(Tenant $tenant): void
    {
        tenancy()->initialize($tenant);
        app(DatabaseManager::class)->connectToTenant($tenant);
    }

    private function logEntriesFor(FbaShipment $shipment): array
    {
        $logFile = storage_path('logs/laravel.log');

        if (! is_file($logFile)) {
            return [];
        }

        $needles = [
            'shipment_id":'.$shipment->id,
            'shipment_id": "'.$shipment->id.'"',
            $shipment->internal_ref,
            $shipment->inbound_plan_id,
        ];

        return collect(file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
            ->filter(fn (string $line) => collect($needles)->filter()->contains(fn (string $needle) => str_contains($line, $needle)))
            ->take(-500)
            ->values()
            ->all();
    }
}
