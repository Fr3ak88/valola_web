<?php

namespace App\Jobs;

use App\Models\Fba\FbaShipment;
use App\Models\Tenant;
use App\Services\Fba\FbaInboundServiceInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RegisterFbaShipmentJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 1200;

    public function __construct(
        public int $tenantId,
        public int $shipmentId,
    ) {
        $this->onQueue('default');
    }

    public function uniqueId(): string
    {
        return 'register-fba-shipment:' . $this->shipmentId;
    }

    public function handle(FbaInboundServiceInterface $service): void
    {
        $tenant = Tenant::on('central')->findOrFail($this->tenantId);
        $dbName = $tenant->getInternal('db_name') ?? Str::slug($tenant->company);

        config(['database.connections.tenant.database' => $dbName]);
        DB::purge('tenant');
        DB::reconnect('tenant');

        $shipment = FbaShipment::on('tenant')->findOrFail($this->shipmentId);

        Log::info('RegisterFbaShipmentJob gestartet', [
            'shipment_id' => $shipment->id,
            'inbound_plan_id' => $shipment->inbound_plan_id,
            'placement_option_id' => $shipment->placement_option_id,
            'shipment_ids' => $shipment->shipment_ids,
        ]);

        try {
            $service->register($shipment);
        } catch (\Throwable $e) {
            Log::error('RegisterFbaShipmentJob fehlgeschlagen', [
                'shipment_id' => $shipment->id,
                'inbound_plan_id' => $shipment->inbound_plan_id,
                'shipment_ids' => $shipment->shipment_ids,
                'error' => $e->getMessage(),
            ]);

            $shipment->markError($e->getMessage());

            // Wichtig: Exception weiterwerfen, damit Laravel den Job
            // als fehlgeschlagen erkennt und tries anwenden kann.
            throw $e;
        }
    }

    public function failed(\Throwable $e): void
    {
        $tenant = Tenant::on('central')->find($this->tenantId);
        if ($tenant) {
            $dbName = $tenant->getInternal('db_name') ?? Str::slug($tenant->company);
            config(['database.connections.tenant.database' => $dbName]);
            DB::purge('tenant');
            DB::reconnect('tenant');
        }

        $shipment = FbaShipment::on('tenant')->find($this->shipmentId);

        if ($shipment) {
            $shipment->markError(
                'Registrierung fehlgeschlagen: ' . $e->getMessage()
            );
        }
    }
}
