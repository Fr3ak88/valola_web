@extends('layouts.app')

@section('title', 'Verschiffung ' . $shipment->reference)

@section('content')
<div class="page-header">
    <a href="{{ route('supply.shipments.index') }}" class="btn btn-sm btn-ghost" style="margin-bottom:var(--space-3)">
        <i data-lucide="arrow-left" width="14" height="14"></i> Zurück
    </a>
    <div class="page-title">{{ $shipment->reference }}</div>
    <div class="page-subtitle">Details der Verschiffung</div>
</div>

<form method="POST" action="{{ route('supply.shipments.update', $shipment) }}">
    @csrf
    @method('PUT')

    <div style="display:grid;grid-template-columns:1fr;gap:var(--space-6);width:100%">
        <div class="card">
            <div class="card-title"><i data-lucide="truck" width="16" height="16"></i> Verschiffungsdetails</div>

            <div class="field">
                <label for="freight_number">Frachtnummer</label>
                <input type="text" id="freight_number" name="freight_number" class="inp" value="{{ old('freight_number', $shipment->freight_number) }}" placeholder="z.B. DHL-123456789">
            </div>

            <div class="field">
                <label for="container_number">Containernummer</label>
                <input type="text" id="container_number" name="container_number" class="inp" value="{{ old('container_number', $shipment->container_number) }}" placeholder="z.B. MSKU1234567">
            </div>

            <div class="field">
                <label for="expected_delivery_date">Voraussichtliches Lieferdatum</label>
                <input type="date" id="expected_delivery_date" name="expected_delivery_date" class="inp" value="{{ old('expected_delivery_date', $shipment->expected_delivery_date?->format('Y-m-d')) }}">
                <div class="field-hint">Bei Änderung wird das Datum automatisch an JTL-Wawi übertragen.</div>
            </div>

            <div style="margin-top:var(--space-6)">
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="save" width="16" height="16"></i> Speichern
                </button>
            </div>
        </div>

        <div class="card">
            <div class="card-title"><i data-lucide="clipboard-list" width="16" height="16"></i> Zugeordnete Bestellungen ({{ $shipment->purchaseOrders->count() }})</div>

            @if($shipment->purchaseOrders->isEmpty())
                <div style="text-align:center;padding:var(--space-6) 0;color:var(--color-text-faint)">
                    Keine Bestellungen zugeordnet.
                </div>
            @else
                <div class="overview-header">
                    <div class="overview-row">
                        <span>Bestellnr.</span>
                        <span>Lieferant</span>
                        <span>Lieferdatum</span>
                        <span>Status</span>
                    </div>
                </div>

                @foreach($shipment->purchaseOrders as $po)
                    @php
                        $statusClasses = [
                            'open' => 'status-pending',
                            'partial' => 'status-warn',
                            'completed' => 'status-ok',
                            'cancelled' => 'status-error',
                        ];
                        $badgeClass = $statusClasses[$po->status] ?? 'status-pending';
                    @endphp
                    <div class="overview-row">
                        <span><b>{{ $po->order_number }}</b></span>
                        <span>{{ $po->supplier_name }}</span>
                        <span>{{ $po->expected_delivery_date?->format('d.m.Y') ?? '—' }}</span>
                        <span>
                            <span class="status-badge {{ $badgeClass }}">{{ $po->status ?? 'offen' }}</span>
                        </span>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</form>
@endsection
