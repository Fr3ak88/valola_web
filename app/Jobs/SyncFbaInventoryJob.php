<?php

namespace App\Jobs;

use App\Models\Fba\AmazonAccount;
use App\Models\Fba\InventorySyncLog;
use App\Models\Tenant;
use App\Services\Fba\FbaInventoryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SyncFbaInventoryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 1800;
    public int $maxExceptions = 3;

    public function __construct(
        public int $tenantId,
        public int $accountId,
    ) {
        $this->onQueue('default');
    }

    public function handle(FbaInventoryService $service): void
    {
        Log::info('FBA Inventory job started', [
            'tenant_id' => $this->tenantId,
            'account_id' => $this->accountId,
        ]);

        $tenant = Tenant::on('central')->findOrFail($this->tenantId);
        $dbName = $tenant->getInternal('db_name') ?? Str::slug($tenant->company);

        config(['database.connections.tenant.database' => $dbName]);
        DB::purge('tenant');
        DB::reconnect('tenant');

        $account = AmazonAccount::on('tenant')->findOrFail($this->accountId);
        $this->sync($account, $service);
    }

    private function sync(AmazonAccount $account, FbaInventoryService $service): void
    {
        $log = null;
        if (\Schema::hasTable('inventory_sync_logs')) {
            $log = InventorySyncLog::on('tenant')->where('amazon_account_id', $account->id)
                ->whereIn('status', ['pending', 'running'])
                ->latest()
                ->first();

            if ($log) {
                $log->update(['status' => 'running']);
            }

            if (!$log) {
                $log = InventorySyncLog::on('tenant')->create([
                    'amazon_account_id' => $account->id,
                    'status'            => 'running',
                    'started_at'        => now(),
                ]);
            }
        }

        try {
            $summaries = $service->getSummaries($account, [], function ($page, $totalFetched, $hasMore) use ($log) {
                if ($log) {
                    $log->update([
                        'current_page' => $page,
                        'fetched_skus' => $totalFetched,
                    ]);
                }
            });

            \Illuminate\Support\Facades\Cache::store('file')->put(
                "fba_inventory_{$account->tenant_id}_{$account->id}",
                $summaries,
                now()->addHours(10)
            );

            if ($log) {
                $log->update([
                    'status'       => 'completed',
                    'total_pages'  => $log->current_page ?? 0,
                    'total_skus'   => count($summaries),
                    'fetched_skus' => count($summaries),
                    'completed_at' => now(),
                ]);
            }

            \Illuminate\Support\Facades\Log::info(
                "FBA Inventory synchronisiert: " . count($summaries) . " SKUs für {$account->name}"
            );
        } catch (\Throwable $e) {
            Log::error("FBA Inventory Sync fehlgeschlagen: {$e->getMessage()}", [
                'account' => $account->name,
                'trace'   => $e->getTraceAsString(),
            ]);

            if ($log) {
                $log->update([
                    'status'        => 'failed',
                    'error_message' => $e->getMessage(),
                    'completed_at'  => now(),
                ]);
            }

            throw $e;
        }
    }
}
