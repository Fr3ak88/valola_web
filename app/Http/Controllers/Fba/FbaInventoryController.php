<?php

namespace App\Http\Controllers\Fba;

use App\Http\Controllers\Controller;
use App\Models\Fba\AmazonAccount;
use App\Models\Fba\InventorySyncLog;
use App\Services\Fba\FbaInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FbaInventoryController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = tenancy()->tenant->id;
        $account = AmazonAccount::on('tenant')->where('active', true)->where('tenant_id', $tenantId)->first();

        if (!$account) {
            return redirect()->route('fba-shipments.index')
                ->with('error', __('logistics.inventory.no_active_account'));
        }

        $cacheKey = "fba_inventory_{$tenantId}_{$account->id}";
        $summaries = \Cache::store('file')->get($cacheKey) ?? [];

        if ($request->has('sku') && $request->sku) {
            $service = app(FbaInventoryService::class);
            try {
                $summaries = $service->getSummaries($account, [
                    'sellerSkus' => [$request->sku],
                ]);
            } catch (\Throwable $e) {
                \Session::flash('error', __('logistics.inventory.fetch_failed', ['error' => $e->getMessage()]));
            }
        }

        // Filter
        if ($request->boolean('hide_zero')) {
            $summaries = array_filter($summaries, fn($item) => ($item['totalQuantity'] ?? 0) > 0);
        }

        if ($search = $request->input('search')) {
            $search = strtolower($search);
            $summaries = array_filter($summaries, function ($item) use ($search) {
                return str_contains(strtolower($item['sellerSku'] ?? ''), $search)
                    || str_contains(strtolower($item['asin'] ?? ''), $search)
                    || str_contains(strtolower($item['productName'] ?? ''), $search)
                    || str_contains(strtolower($item['fnSku'] ?? ''), $search);
            });
        }

        $summaries = array_values($summaries);

        // Sort
        $sortField = $request->input('sort', 'sellerSku');
        $sortDir = $request->input('dir', 'asc');

        $sortable = ['sellerSku', 'asin', 'productName', 'totalQuantity', 'fulfillable', 'inboundReceiving', 'inboundShipped'];
        if (in_array($sortField, $sortable)) {
            usort($summaries, function ($a, $b) use ($sortField, $sortDir) {
                $valA = match($sortField) {
                    'fulfillable' => $a['inventoryDetails']['fulfillableQuantity'] ?? 0,
                    'inboundReceiving' => $a['inventoryDetails']['inboundReceivingQuantity'] ?? 0,
                    'inboundShipped' => $a['inventoryDetails']['inboundShippedQuantity'] ?? 0,
                    default => $a[$sortField] ?? '',
                };
                $valB = match($sortField) {
                    'fulfillable' => $b['inventoryDetails']['fulfillableQuantity'] ?? 0,
                    'inboundReceiving' => $b['inventoryDetails']['inboundReceivingQuantity'] ?? 0,
                    'inboundShipped' => $b['inventoryDetails']['inboundShippedQuantity'] ?? 0,
                    default => $b[$sortField] ?? '',
                };
                if (is_numeric($valA) && is_numeric($valB)) {
                    return $sortDir === 'asc' ? $valA <=> $valB : $valB <=> $valA;
                }
                return $sortDir === 'asc' ? strcasecmp((string)$valA, (string)$valB) : strcasecmp((string)$valB, (string)$valA);
            });
        }

        // Pagination
        $perPage = 100;
        $total = count($summaries);
        $currentPage = max(1, (int) $request->input('page', 1));
        $totalPages = max(1, (int) ceil($total / $perPage));
        $currentPage = min($currentPage, $totalPages);
        $paginated = array_slice($summaries, ($currentPage - 1) * $perPage, $perPage);

        $activeSync = null;
        if (\Schema::hasTable('inventory_sync_logs')) {
            $activeSync = InventorySyncLog::on('tenant')->where('amazon_account_id', $account->id)
                ->latest()
                ->first();
        }

        return view('fba-inventory.index', [
            'summaries'    => $paginated,
            'account'      => $account,
            'activeSync'   => $activeSync,
            'total'        => $total,
            'currentPage'  => $currentPage,
            'totalPages'   => $totalPages,
            'sortField'    => $sortField,
            'sortDir'      => $sortDir,
            'search'       => $request->input('search', ''),
            'hideZero'     => $request->boolean('hide_zero'),
        ]);
    }

    public function sync()
    {
        $tenantId = tenancy()->tenant->id;
        $account = AmazonAccount::on('tenant')->where('active', true)->where('tenant_id', $tenantId)->first();

        if (!$account) {
            return redirect()->route('fba-shipments.index')
                ->with('error', __('logistics.inventory.no_active_account'));
        }

        if (\Schema::hasTable('inventory_sync_logs')) {
            // Alle alten pending/running Logs zurücksetzen (auch < 30 Min)
            InventorySyncLog::on('tenant')->where('amazon_account_id', $account->id)
                ->whereIn('status', ['pending', 'running'])
                ->update(['status' => 'failed', 'error_message' => 'Reset: neuer Sync gestartet']);

            InventorySyncLog::on('tenant')->create([
                'amazon_account_id' => $account->id,
                'status'            => 'running',
                'started_at'        => now(),
            ]);
        }

        \App\Jobs\SyncFbaInventoryJob::dispatch($tenantId, $account->id);
        Log::info('FBA Inventory sync queued', [
            'tenant_id' => $tenantId,
            'account_id' => $account->id,
        ]);

        return redirect()->route('fba-inventory.index')
            ->with('success', __('logistics.inventory.sync_started'))
            ->withQuery(['syncing' => '1']);
    }

    public function syncProgress()
    {
        $tenantId = tenancy()->tenant->id;
        $account = AmazonAccount::on('tenant')->where('active', true)->where('tenant_id', $tenantId)->first();

        if (!$account || !\Schema::hasTable('inventory_sync_logs')) {
            return response()->json(['status' => 'none']);
        }

        $log = InventorySyncLog::on('tenant')->where('amazon_account_id', $account->id)
            ->latest()
            ->first();

        if (!$log) {
            return response()->json(['status' => 'none']);
        }

        return response()->json([
            'status'       => $log->status,
            'current_page' => $log->current_page,
            'total_pages'  => $log->total_pages,
            'fetched_skus' => $log->fetched_skus,
            'total_skus'   => $log->total_skus,
            'started_at'   => $log->started_at?->timestamp,
            'error'        => $log->error_message,
        ]);
    }
}
