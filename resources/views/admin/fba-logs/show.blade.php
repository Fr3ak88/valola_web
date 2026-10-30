@extends('layouts.admin')

@section('title', 'FBA Logs: ' . $shipment->internal_ref)

@section('content')
<div class="page-header" style="display:flex;align-items:start;justify-content:space-between;gap:var(--space-4)">
    <div>
        <div class="page-title">{{ $shipment->internal_ref }}</div>
        <div class="page-subtitle">{{ $tenant->company }} · Shipment #{{ $shipment->id }} · {{ count($logEntries) }} Logzeilen</div>
    </div>
    <a href="{{ route('admin.fba-logs.index', ['q' => $shipment->internal_ref]) }}" class="btn btn-secondary"><i data-lucide="arrow-left" width="16" height="16"></i> Zur Übersicht</a>
</div>

<div class="card" style="margin-bottom:var(--space-6)">
    <div class="stats-row">
        <div><div class="stat-label">Status</div><div class="stat-value" style="font-size:var(--text-lg)">{{ $shipment->status }}</div></div>
        <div><div class="stat-label">Amazon Plan</div><div class="stat-value" style="font-size:var(--text-lg)">{{ $shipment->inbound_plan_id ?: 'Noch nicht erstellt' }}</div></div>
        <div><div class="stat-label">JTL Referenz</div><div class="stat-value" style="font-size:var(--text-lg)">{{ $shipment->jtl_ref ?: '—' }}</div></div>
    </div>
</div>

<div class="card">
    <div class="card-title"><i data-lucide="terminal" width="16" height="16"></i> Technische Logeinträge</div>
    @if($logEntries)
        <div style="margin-top:var(--space-4);font-family:var(--font-mono);font-size:0.75rem;line-height:1.6;background:#0d1117;color:#c9d1d9;padding:var(--space-4);border-radius:var(--radius-md);overflow:auto;max-height:65vh">
            @foreach($logEntries as $line)
                <div style="border-bottom:1px solid #21262d;padding:var(--space-2) 0">{{ $line }}</div>
            @endforeach
        </div>
    @else
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-muted)">Keine Logeinträge zu dieser Umlagerung gefunden.</div>
    @endif
</div>
@endsection
