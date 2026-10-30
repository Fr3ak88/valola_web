@extends('layouts.admin')

@section('title', 'FBA Logs — Admin')

@section('content')
<div class="page-header">
    <div class="page-title">FBA Umlagerungs-Logs</div>
    <div class="page-subtitle">Umlagerungen aller Firmen durchsuchen und technische Abläufe einsehen</div>
</div>

<div class="card" style="margin-bottom:var(--space-6)">
    <form method="GET" action="{{ route('admin.fba-logs.index') }}" style="display:flex;gap:var(--space-3);align-items:end;flex-wrap:wrap">
        <div class="field" style="margin:0;flex:1;min-width:16rem">
            <label for="q">Umlagerungsnummer suchen</label>
            <input id="q" name="q" class="inp" value="{{ $search }}" placeholder="z. B. UML-2026-0042" autofocus>
        </div>
        <button type="submit" class="btn btn-primary"><i data-lucide="search" width="16" height="16"></i> Suchen</button>
        @if($search !== '')
            <a href="{{ route('admin.fba-logs.index') }}" class="btn btn-secondary">Zurücksetzen</a>
        @endif
    </form>
</div>

<div class="card">
    <div class="card-title"><i data-lucide="scroll-text" width="16" height="16"></i> {{ $search !== '' ? 'Suchergebnisse' : 'Letzte Umlagerungen' }}</div>
    <div class="table-wrap" style="margin-top:var(--space-4)">
        <table class="article-table">
            <thead><tr><th>Umlagerung</th><th>Firma</th><th>Amazon Plan</th><th>Status</th><th>Erstellt</th><th></th></tr></thead>
            <tbody>
                @forelse($shipments as $entry)
                    <tr>
                        <td><b>{{ $entry['shipment']->internal_ref }}</b>@if($entry['shipment']->jtl_ref)<br><span class="article-sku">JTL: {{ $entry['shipment']->jtl_ref }}</span>@endif</td>
                        <td>{{ $entry['tenant']->company }}</td>
                        <td class="article-sku">{{ $entry['shipment']->inbound_plan_id ?: 'Noch nicht erstellt' }}</td>
                        <td><span class="status-badge {{ $entry['shipment']->status === 'error' ? 'status-error' : 'status-pending' }}">{{ $entry['shipment']->status }}</span></td>
                        <td class="article-sku">{{ $entry['shipment']->created_at->format('d.m.Y H:i') }}</td>
                        <td><a href="{{ route('admin.fba-logs.show', ['tenant' => $entry['tenant'], 'shipmentId' => $entry['shipment']->id]) }}" class="btn btn-sm btn-secondary"><i data-lucide="scroll-text" width="14" height="14"></i> Logs</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:var(--color-text-muted);text-align:center;padding:var(--space-8)">{{ $search !== '' ? 'Keine Umlagerung mit dieser Nummer gefunden.' : 'Noch keine FBA-Umlagerungen vorhanden.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
