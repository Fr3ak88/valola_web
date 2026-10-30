@extends('layouts.app')

@section('title', 'Verschiffung anlegen')

@section('content')
<div class="page-header">
    <a href="{{ route('supply.shipments.index') }}" class="btn btn-sm btn-ghost" style="margin-bottom:var(--space-3)">
        <i data-lucide="arrow-left" width="14" height="14"></i> Zurück
    </a>
    <div class="page-title">Verschiffung anlegen</div>
    <div class="page-subtitle">Wähle die Lieferantenbestellungen aus, die gemeinsam verschifft werden.</div>
</div>

<div class="card">
    @if($purchaseOrders->isEmpty())
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
            Keine freien Lieferantenbestellungen vorhanden.
        </div>
    @else
        <form method="POST" action="{{ route('supply.shipments.store-from-purchase-orders') }}">
            @csrf
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:var(--space-4)">
                <div class="card-title" style="margin:0"><i data-lucide="clipboard-list" width="16" height="16"></i> Bestellungen auswählen</div>
                <label style="display:flex;align-items:center;gap:var(--space-2);font-size:var(--text-sm);cursor:pointer">
                    <input type="checkbox" id="selectAllPurchaseOrders"> Alle auswählen
                </label>
            </div>

            @if($errors->has('purchase_order_ids'))
                <div class="alert alert-error" style="margin-bottom:var(--space-4)">{{ $errors->first('purchase_order_ids') }}</div>
            @endif

            <div style="max-height:calc(100dvh - 340px);overflow:auto;border-top:1px solid var(--color-border)">
                @foreach($purchaseOrders as $po)
                    <label style="display:grid;grid-template-columns:24px 150px minmax(180px,1fr) 150px 140px;gap:var(--space-3);align-items:center;padding:var(--space-3) var(--space-4);border-bottom:1px solid var(--color-border);cursor:pointer;min-width:720px">
                        <input type="checkbox" name="purchase_order_ids[]" value="{{ $po->id }}" class="purchase-order-selector" @checked(in_array($po->id, old('purchase_order_ids', [])))>
                        <b>{{ $po->order_number }}</b>
                        <span>{{ $po->supplier_name }}</span>
                        <span>{{ $po->expected_delivery_date ? \Carbon\Carbon::parse($po->expected_delivery_date)->format('d.m.Y') : '—' }}</span>
                        <span class="status-badge status-pending">{{ $po->status }}</span>
                    </label>
                @endforeach
            </div>

            <div style="margin-top:var(--space-5)">
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="truck" width="16" height="16"></i> Verschiffung erstellen
                </button>
            </div>
        </form>
    @endif
</div>
@endsection

@section('scripts')
<script>
const selectAllPurchaseOrders = document.getElementById('selectAllPurchaseOrders');
selectAllPurchaseOrders?.addEventListener('change', () => {
    document.querySelectorAll('.purchase-order-selector').forEach((checkbox) => {
        checkbox.checked = selectAllPurchaseOrders.checked;
    });
});
</script>
@endsection
