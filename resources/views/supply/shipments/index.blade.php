@extends('layouts.app')

@section('title', 'Verschiffungen')

@section('content')
<div class="page-header">
    <div class="page-title">Verschiffungen</div>
    <div class="page-subtitle">Lieferantenbestellungen zusammenführen und versenden</div>
    <div style="margin-left:auto">
        <a href="{{ route('supply.shipments.select-purchase-orders') }}" class="btn btn-primary">
            <i data-lucide="plus" width="16" height="16"></i> Neue Verschiffung
        </a>
    </div>
</div>

<div class="card">
    <div class="card-title"><i data-lucide="truck" width="16" height="16"></i> Verschiffungen</div>

    @if($shipments->isEmpty())
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
            Noch keine Verschiffungen vorhanden.<br>
            <a href="{{ route('supply.shipments.select-purchase-orders') }}" style="color:var(--color-primary);text-decoration:none">Erste Verschiffung erstellen →</a>
        </div>
    @else
        <div class="overview-header">
            <div class="overview-row">
                <span>Referenz</span>
                <span>Frachtnummer</span>
                <span>Vorauss. Lieferdatum</span>
                <span>Bestellungen</span>
                <span>Erstellt</span>
            </div>
        </div>

        @foreach($shipments as $shipment)
            <div class="overview-row">
                <span>
                    <a href="{{ route('supply.shipments.show', $shipment) }}" style="color:var(--color-text);text-decoration:none">
                        <b>{{ $shipment->reference }}</b>
                    </a>
                </span>
                <span>{{ $shipment->freight_number ?? '—' }}</span>
                <span>{{ $shipment->expected_delivery_date?->format('d.m.Y') ?? '—' }}</span>
                <span>
                    <span class="status-badge status-ok">{{ $shipment->purchase_orders_count }}</span>
                </span>
                <span>{{ $shipment->created_at->format('d.m.Y H:i') }}</span>
            </div>
        @endforeach

        <div style="margin-top:var(--space-4)">
            {{ $shipments->links() }}
        </div>
    @endif
</div>
@endsection
