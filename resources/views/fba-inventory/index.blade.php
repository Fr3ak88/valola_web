@extends('layouts.app')

@section('title', __('logistics.inventory.title'))

@section('content')
<div class="page-header">
    <div class="page-title">{{ __('logistics.inventory.title') }}</div>
    <div class="page-subtitle">{{ __('logistics.inventory.subtitle') }}</div>
</div>

<div style="display:flex;gap:var(--space-3);margin-bottom:var(--space-4)">
    <form method="POST" action="{{ route('fba-inventory.sync') }}">
        @csrf
        <button type="submit" class="btn btn-primary" id="syncBtn">
            <i data-lucide="refresh-cw" width="16" height="16"></i> {{ __('logistics.inventory.sync') }}
        </button>
    </form>
</div>

<div id="syncProgress" style="display:none;margin-bottom:var(--space-4)">
    <div class="card">
        <div class="card-title"><i data-lucide="loader" width="16" height="16" class="spin"></i> {{ __('logistics.inventory.syncing') }}</div>
        <div style="margin-bottom:var(--space-3)">
            <div style="display:flex;justify-content:space-between;margin-bottom:var(--space-2)">
                <span id="progressText" style="font-size:var(--text-sm);color:var(--color-text-muted)">{{ __('logistics.inventory.page_fetched', ['page' => 0]) }}</span>
                <span id="progressPercent" style="font-size:var(--text-sm);font-weight:600">0%</span>
            </div>
            <div style="height:8px;background:var(--color-bg);border-radius:var(--radius-full);overflow:hidden">
                <div id="progressBar" style="height:100%;width:0%;background:var(--color-primary);border-radius:var(--radius-full);transition:width 0.3s ease"></div>
            </div>
        </div>
        <div id="progressSkus" style="font-size:var(--text-xs);color:var(--color-text-faint)">{{ __('logistics.inventory.skus_fetched', ['count' => 0]) }}</div>
    </div>
</div>

<div id="syncError" style="display:none;margin-bottom:var(--space-4)">
    <div class="alert alert-error">
        <i data-lucide="alert-triangle" width="18" height="18" class="alert-icon"></i>
        <div id="syncErrorText"></div>
    </div>
</div>

<div class="card">
    <div class="card-title"><i data-lucide="boxes" width="16" height="16"></i> {{ __('logistics.inventory.inventory', ['count' => $total]) }}</div>

    {{-- Filter & Suche --}}
    <form method="GET" action="{{ route('fba-inventory.index') }}" id="filterForm" style="display:flex;flex-wrap:wrap;gap:var(--space-3);margin-bottom:var(--space-4);align-items:end">
        <div style="flex:1;min-width:200px">
            <label style="font-size:var(--text-xs);color:var(--color-text-muted);display:block;margin-bottom:var(--space-1)">{{ __('logistics.inventory.search') }}</label>
            <input type="text" name="search" class="inp" placeholder="{{ __('logistics.inventory.search_placeholder') }}" value="{{ $search }}">
        </div>
        <div style="display:flex;align-items:end;gap:var(--space-2)">
            <label style="display:flex;align-items:center;gap:var(--space-2);cursor:pointer;padding:var(--space-2) 0">
                <input type="checkbox" name="hide_zero" value="1" {{ $hideZero ? 'checked' : '' }} onchange="this.form.submit()" style="width:16px;height:16px">
                <span style="font-size:var(--text-sm);color:var(--color-text-muted)">{{ __('logistics.inventory.hide_zero') }}</span>
            </label>
        </div>
        <input type="hidden" name="sort" value="{{ $sortField }}">
        <input type="hidden" name="dir" value="{{ $sortDir }}">
        <button type="submit" class="btn btn-ghost">{{ __('logistics.inventory.filter') }}</button>
    </form>

    {{-- Tabelle --}}
    <div style="overflow-x:auto">
        <table class="article-table">
            <thead>
                <tr>
                    @php
                    $columns = [
                        'sellerSku' => 'SKU',
                        'asin' => 'ASIN',
                        'fnSku' => 'FNSKU',
                        'productName' => __('logistics.inventory.product_name'),
                        'totalQuantity' => __('logistics.inventory.total'),
                        'fulfillable' => __('logistics.inventory.available'),
                        'inboundReceiving' => __('logistics.inventory.at_fc'),
                        'inboundShipped' => __('logistics.inventory.in_transit'),
                    ];
                    @endphp
                    @foreach($columns as $field => $label)
                    @php
                        $active = $sortField === $field;
                        $nextDir = ($active && $sortDir === 'asc') ? 'desc' : 'asc';
                        $arrow = $active ? ($sortDir === 'asc' ? ' ▲' : ' ▼') : '';
                    @endphp
                    <th style="cursor:pointer;user-select:none;white-space:nowrap" onclick="sortBy('{{ $field }}', '{{ $nextDir }}')">{{ $label }}{{ $arrow }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($summaries as $item)
                <tr>
                    <td class="article-sku">{{ $item['sellerSku'] ?? '—' }}</td>
                    <td class="article-sku">{{ $item['asin'] ?? '—' }}</td>
                    <td class="article-sku">{{ $item['fnSku'] ?? '—' }}</td>
                    <td>{{ $item['productName'] ?? '—' }}</td>
                    <td style="font-family:var(--font-mono)">{{ $item['totalQuantity'] ?? 0 }}</td>
                    <td style="font-family:var(--font-mono);color:var(--color-ok)">{{ $item['inventoryDetails']['fulfillableQuantity'] ?? 0 }}</td>
                    <td style="font-family:var(--font-mono)">{{ $item['inventoryDetails']['inboundReceivingQuantity'] ?? 0 }}</td>
                    <td style="font-family:var(--font-mono)">{{ $item['inventoryDetails']['inboundShippedQuantity'] ?? 0 }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center;color:var(--color-muted)">
                        {{ __('logistics.inventory.empty') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if($totalPages > 1)
    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:var(--space-4);flex-wrap:wrap;gap:var(--space-3)">
        <span style="font-size:var(--text-sm);color:var(--color-text-muted)">
            {{ __('logistics.inventory.page_of_results', ['page' => $currentPage, 'totalPages' => $totalPages, 'count' => $total]) }}
        </span>
        <div style="display:flex;gap:var(--space-2)">
            @if($currentPage > 1)
                <a href="{{ route('fba-inventory.index', array_merge(request()->query(), ['page' => 1])) }}" class="btn btn-ghost btn-sm">&laquo;</a>
                <a href="{{ route('fba-inventory.index', array_merge(request()->query(), ['page' => $currentPage - 1])) }}" class="btn btn-ghost btn-sm">&lsaquo;</a>
            @endif

            @php
                $range = 2;
                $start = max(1, $currentPage - $range);
                $end = min($totalPages, $currentPage + $range);
            @endphp

            @if($start > 1)
                <a href="{{ route('fba-inventory.index', array_merge(request()->query(), ['page' => 1])) }}" class="btn btn-ghost btn-sm">1</a>
                @if($start > 2)
                    <span style="padding:var(--space-2);color:var(--color-text-faint)">…</span>
                @endif
            @endif

            @for($i = $start; $i <= $end; $i++)
                <a href="{{ route('fba-inventory.index', array_merge(request()->query(), ['page' => $i])) }}"
                   class="btn btn-sm {{ $i === $currentPage ? 'btn-primary' : 'btn-ghost' }}">{{ $i }}</a>
            @endfor

            @if($end < $totalPages)
                @if($end < $totalPages - 1)
                    <span style="padding:var(--space-2);color:var(--color-text-faint)">…</span>
                @endif
                <a href="{{ route('fba-inventory.index', array_merge(request()->query(), ['page' => $totalPages])) }}" class="btn btn-ghost btn-sm">{{ $totalPages }}</a>
            @endif

            @if($currentPage < $totalPages)
                <a href="{{ route('fba-inventory.index', array_merge(request()->query(), ['page' => $currentPage + 1])) }}" class="btn btn-ghost btn-sm">&rsaquo;</a>
                <a href="{{ route('fba-inventory.index', array_merge(request()->query(), ['page' => $totalPages])) }}" class="btn btn-ghost btn-sm">&raquo;</a>
            @endif
        </div>
    </div>
    @endif
</div>

<style>
.spin { animation: spin 1s linear infinite; }
@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
</style>

<script>
function sortBy(field, dir) {
    const form = document.getElementById('filterForm');
    form.querySelector('input[name="sort"]').value = field;
    form.querySelector('input[name="dir"]').value = dir;
    form.submit();
}

const progressUrl = '{{ route("fba-inventory.sync-progress") }}';
const syncProgress = document.getElementById('syncProgress');
const syncError = document.getElementById('syncError');
const progressBar = document.getElementById('progressBar');
const progressText = document.getElementById('progressText');
const progressPercent = document.getElementById('progressPercent');
const progressSkus = document.getElementById('progressSkus');
const syncErrorText = document.getElementById('syncErrorText');
const syncBtn = document.getElementById('syncBtn');
let pollInterval = null;
let freshSync = false;

function startPolling() {
    if (pollInterval) return;
    pollInterval = setInterval(checkProgress, 2000);
}

function stopPolling() {
    if (pollInterval) {
        clearInterval(pollInterval);
        pollInterval = null;
    }
    syncBtn.disabled = false;
}

async function checkProgress() {
    try {
        const resp = await fetch(progressUrl, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
            }
        });
        const data = await resp.json();

        if (data.status === 'none') {
            syncProgress.style.display = 'none';
            stopPolling();
            return;
        }

        if (data.status === 'completed') {
            if (freshSync) {
                stopPolling();
                syncProgress.style.display = 'block';
                progressBar.style.width = '100%';
                progressPercent.textContent = '100%';
                progressText.textContent = @json(__('logistics.inventory.sync_completed'));
                progressSkus.textContent = @json(__('logistics.inventory.skus_synced', ['count' => ':count'])).replace(':count', data.total_skus);
                setTimeout(() => { location.reload(); }, 2000);
                freshSync = false;
            } else {
                syncProgress.style.display = 'none';
                stopPolling();
            }
            return;
        }

        if (data.status === 'failed') {
            freshSync = false;
            stopPolling();
            syncProgress.style.display = 'none';
            syncError.style.display = 'block';
            syncErrorText.textContent = @json(__('logistics.inventory.sync_failed', ['error' => ':error'])).replace(':error', data.error || @json(__('logistics.inventory.unknown_error')));
            return;
        }

        if (data.status === 'running' || data.status === 'pending') {
            freshSync = true;
            syncProgress.style.display = 'block';
            syncError.style.display = 'none';
            syncBtn.disabled = false;

            let pct = 0;
            if (data.total_skus && data.total_skus > 0) {
                pct = Math.min(Math.round((data.fetched_skus / data.total_skus) * 100), 95);
            } else if (data.current_page > 0) {
                pct = Math.min(Math.round(95 * (1 - Math.exp(-data.current_page / 30))), 95);
            }
            progressBar.style.width = pct + '%';
            progressText.textContent = data.status === 'pending' ? @json(__('logistics.inventory.waiting')) : @json(__('logistics.inventory.page_fetched', ['page' => ':page'])).replace(':page', data.current_page);
            progressPercent.textContent = pct + '%';
            progressSkus.textContent = @json(__('logistics.inventory.skus_fetched', ['count' => ':count'])).replace(':count', data.fetched_skus) + (data.total_skus ? ' / ~' + data.total_skus : '');
            return;
        }
    } catch (e) {
        // Ignore polling errors
    }
}

document.addEventListener('DOMContentLoaded', function() {
    if (window.location.search.indexOf('syncing=1') !== -1) {
        freshSync = true;
        syncProgress.style.display = 'block';
        syncBtn.disabled = false;
    }
    startPolling();
    checkProgress();
});
</script>
@endsection
