@extends('layouts.app')

@section('title', 'Neue Verschiffung')

@section('content')
<div class="page-header">
    <a href="{{ route('supply.shipments.index') }}" class="btn btn-sm btn-ghost" style="margin-bottom:var(--space-3)">
        <i data-lucide="arrow-left" width="14" height="14"></i> Zurück
    </a>
    <div class="page-title">Neue Verschiffung</div>
    <div class="page-subtitle">Lieferantenbestellungen auswählen und zu einer Verschiffung zusammenfassen</div>
</div>

@if($purchaseOrders->isEmpty())
    <div class="card">
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
            Keine freien Lieferantenbestellungen vorhanden.<br>
            <a href="{{ route('supply.purchase-orders.index') }}" style="color:var(--color-primary);text-decoration:none">Zurück zu Bestellungen →</a>
        </div>
    </div>
@else
    <form method="POST" action="{{ route('supply.shipments.store') }}">
        @csrf
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-6);max-width:56rem">
            <div class="card">
                <div class="card-title"><i data-lucide="truck" width="16" height="16"></i> Verschiffungsdetails</div>

                <div class="field">
                    <label for="freight_number">Frachtnummer</label>
                    <input type="text" id="freight_number" name="freight_number" class="inp" value="{{ old('freight_number') }}" placeholder="z.B. DHL-123456789">
                </div>

                <div class="field">
                    <label for="expected_delivery_date">Voraussichtliches Lieferdatum</label>
                    <input type="date" id="expected_delivery_date" name="expected_delivery_date" class="inp" value="{{ old('expected_delivery_date') }}">
                </div>
            </div>

            <div class="card">
                <div class="card-title"><i data-lucide="clipboard-list" width="16" height="16"></i> Bestellungen auswählen</div>

                @if($errors->has('purchase_order_ids'))
                    <div style="padding:var(--space-3) var(--space-4);border-radius:var(--radius-lg);margin-bottom:var(--space-4);font-size:var(--text-sm);background:var(--color-error-highlight);color:var(--color-error);border:1px solid var(--color-error)">
                        {{ $errors->first('purchase_order_ids') }}
                    </div>
                @endif

                <div style="max-height:400px;overflow-y:auto">
                    @foreach($purchaseOrders as $po)
                        <label style="display:flex;align-items:flex-start;gap:var(--space-3);padding:var(--space-3) var(--space-4);border-bottom:1px solid var(--color-border);cursor:pointer">
                            <input type="checkbox" name="purchase_order_ids[]" value="{{ $po->id }}" {{ in_array($po->id, old('purchase_order_ids', [])) ? 'checked' : '' }} style="margin-top:2px">
                            <div>
                                <div style="font-weight:500">{{ $po->order_number }}</div>
                                <div style="font-size:var(--text-sm);color:var(--color-text-muted)">
                                    {{ $po->supplier_name }}
                                    @if($po->expected_delivery_date)
                                        · Lieferung: {{ $po->expected_delivery_date->format('d.m.Y') }}
                                    @endif
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div style="margin-top:var(--space-6)">
            <button type="submit" class="btn btn-primary">
                <i data-lucide="save" width="16" height="16"></i> Verschiffung erstellen
            </button>
        </div>
    </form>
@endif
@endsection
