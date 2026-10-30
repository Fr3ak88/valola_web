<?php

namespace App\Jobs;

use App\Models\Fba\FbaShipment;
use App\Models\Tenant;
use App\Services\Fba\FbaInboundServiceInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PollShipmentStatusJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 30;

    public function __construct(
        public int $tenantId,
        public int $shipmentId,
    ) {
        $this->onQueue('default');
    }

    public function handle(FbaInboundServiceInterface $service): void
    {
        $tenant = Tenant::on('central')->findOrFail($this->tenantId);
        $dbName = $tenant->getInternal('db_name') ?? Str::slug($tenant->company);

        config(['database.connections.tenant.database' => $dbName]);
        DB::purge('tenant');
        DB::reconnect('tenant');

        try {
            $shipment = FbaShipment::on('tenant')->findOrFail($this->shipmentId);
            $result = $service->getShipmentStatus($shipment);

            $planStatus = $result['plan_status'] ?? null;

            $newStatus = match (true) {
                $planStatus === 'ACTIVE'                    => FbaShipment::STATUS_PLAN_READY,
                $planStatus === 'SHIPPED'                   => FbaShipment::STATUS_SHIPPED,
                $planStatus === 'READY_TO_SHIP'             => FbaShipment::STATUS_LABEL_READY,
                $planStatus === 'CLOSED'                    => FbaShipment::STATUS_COMPLETED,
                $planStatus === 'CANCELLED'                 => FbaShipment::STATUS_ERROR,
                in_array($planStatus, ['DELETED', null])    => null,
                default => null,
            };

            if (!empty($result['shipments'])) {
                foreach ($result['shipments'] as $s) {
                    $split = $shipment->splits()
                        ->where('amazon_shipment_id', $s['shipmentId'])
                        ->first();

                    if ($split) {
                        $split->update([
                            'shipment_confirmation_id' => $s['shipmentConfirmationId'] ?? $split->shipment_confirmation_id,
                            'status' => $s['status'] ?? $split->status,
                        ]);
                    }
                }
            }

            if ($newStatus && $newStatus !== $shipment->status) {
                $shipment->update(['status' => $newStatus]);
                Log::info("Status-Polling: {$shipment->internal_ref} → {$newStatus}");
            }

            \App\Events\ShipmentStatusUpdated::dispatch(
                $shipment->id,
                $planStatus
            );
        } catch (\Throwable $e) {
            Log::error(
                "Status-Polling fehlgeschlagen für Shipment {$this->shipmentId}: " . $e->getMessage()
            );
        }
    }
}
