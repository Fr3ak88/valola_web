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

class CreateInboundPlanJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 1200;

    public function __construct(
        public int $tenantId,
        public int $shipmentId,
    ) {
        $this->onQueue('default');
    }

    public function uniqueId(): string
    {
        return 'create-inbound-plan:' . $this->shipmentId;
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
            $service->createInboundPlan($shipment);
        } catch (\Throwable $e) {
            Log::error('CreateInboundPlanJob fehlgeschlagen', [
                'shipment_id' => $this->shipmentId,
                'error'       => $e->getMessage(),
            ]);

            $shipment = FbaShipment::on('tenant')->find($this->shipmentId);
            if ($shipment) {
                $shipment->markError($e->getMessage());
            }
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
            $shipment->markError('Job fehlgeschlagen: ' . $e->getMessage());
        }
    }
}
