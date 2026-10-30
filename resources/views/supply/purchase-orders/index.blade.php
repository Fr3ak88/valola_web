@extends('layouts.app')

@section('title', 'Lieferantenbestellungen')

@section('content')
<div class="page-header">
    <div class="page-title">Lieferantenbestellungen</div>
    <div class="page-subtitle">Bestellungen aus der JTL-Wawi Datenbank</div>
    <div style="margin-left:auto">
        <a href="{{ route('supply.purchase-orders.index', request()->query()) }}" class="btn btn-secondary">
            <i data-lucide="refresh-cw" width="16" height="16"></i> Aktualisieren
        </a>
    </div>
</div>

<div class="card">
    <div class="card-title"><i data-lucide="clipboard-list" width="16" height="16"></i> Bestellungen</div>

    <form method="GET" action="{{ route('supply.purchase-orders.index') }}" style="display:flex;align-items:end;gap:var(--space-3);margin-bottom:var(--space-5);flex-wrap:wrap">
        <div class="form-group" style="margin:0;min-width:220px">
            <label for="period">Erstellt am</label>
            <select id="period" name="period" class="form-control">
                <option value="last_30_days" @selected($period === 'last_30_days')>Letzte 30 Tage</option>
                <option value="today" @selected($period === 'today')>Heute</option>
                <option value="date" @selected($period === 'date')>Datum</option>
                <option value="month" @selected($period === 'month')>Monat</option>
                <option value="year" @selected($period === 'year')>Jahr</option>
            </select>
        </div>
        <div class="form-group filter-value" data-period="date" style="margin:0;min-width:180px">
            <label for="filter_date">Datum</label>
            <input id="filter_date" type="date" name="filter_date" class="form-control" value="{{ $filterDate }}">
        </div>
        <div class="form-group filter-value" data-period="month" style="margin:0;min-width:180px">
            <label for="filter_month">Monat</label>
            <input id="filter_month" type="month" name="filter_month" class="form-control" value="{{ $filterMonth }}">
        </div>
        <div class="form-group filter-value" data-period="year" style="margin:0;min-width:180px">
            <label for="filter_year">Jahr</label>
            <select id="filter_year" name="filter_year" class="form-control">
                @foreach($availableYears as $year)
                    <option value="{{ $year }}" @selected($filterYear === $year)>{{ $year }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Filtern</button>
    </form>

    @if($purchaseOrders->isEmpty())
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
            Noch keine Lieferantenbestellungen vorhanden.<br>
            Für den gewählten Zeitraum wurden keine Bestellungen gefunden.
        </div>
    @else
        @php
            $sortUrl = function (string $field) use ($sort, $direction) {
                return route('supply.purchase-orders.index', array_merge(request()->query(), [
                    'sort' => $field,
                    'direction' => $sort === $field && $direction === 'asc' ? 'desc' : 'asc',
                ]));
            };
            $sortIndicator = function (string $field) use ($sort, $direction) {
                return $sort === $field ? ($direction === 'asc' ? ' ↑' : ' ↓') : '';
            };
        @endphp
        <div class="purchase-orders-table">
        <div class="overview-header purchase-orders-header">
            <div class="overview-row">
                <span class="resizable-column"><a href="{{ $sortUrl('created') }}">Erstellt am{{ $sortIndicator('created') }}</a><button type="button" class="column-resizer" aria-label="Breite von Erstellt am anpassen"></button></span>
                <span class="resizable-column"><a href="{{ $sortUrl('order_number') }}">Bestellnr.{{ $sortIndicator('order_number') }}</a><button type="button" class="column-resizer" aria-label="Breite von Bestellnr. anpassen"></button></span>
                <span class="resizable-column">Fremdbelegnr.<button type="button" class="column-resizer" aria-label="Breite von Fremdbelegnr. anpassen"></button></span>
                <span class="resizable-column">Lieferant<button type="button" class="column-resizer" aria-label="Breite von Lieferant anpassen"></button></span>
                <span class="resizable-column"><a href="{{ $sortUrl('status') }}">Status{{ $sortIndicator('status') }}</a><button type="button" class="column-resizer" aria-label="Breite von Status anpassen"></button></span>
                <span class="resizable-column">Lager<button type="button" class="column-resizer" aria-label="Breite von Lager anpassen"></button></span>
                <span class="resizable-column"><a href="{{ $sortUrl('delivery_date') }}">Lieferdatum{{ $sortIndicator('delivery_date') }}</a><button type="button" class="column-resizer" aria-label="Breite von Lieferdatum anpassen"></button></span>
                <span class="resizable-column">Bestätigt<button type="button" class="column-resizer" aria-label="Breite von Bestätigt anpassen"></button></span>
                <span class="resizable-column">Kommentar<button type="button" class="column-resizer" aria-label="Breite von Kommentar anpassen"></button></span>
            </div>
        </div>

        <div class="purchase-orders-list-scroll">
        @foreach($purchaseOrders as $po)
            @php
                $statusClasses = [
                    'Offen' => 'status-pending',
                    'Freigegeben' => 'status-pending',
                    'In Bearbeitung' => 'status-warn',
                    'Teilgeliefert' => 'status-warn',
                    'Abgeschlossen' => 'status-ok',
                ];
                $badgeClass = $statusClasses[$po->status] ?? 'status-pending';
            @endphp
            <div class="overview-row">
                <span>
                    {{ $po->created_at ? \Carbon\Carbon::parse($po->created_at)->format('d.m.Y') : '—' }}
                </span>
                <span>
                    <b>{{ $po->order_number }}</b>
                </span>
                <span>{{ $po->external_reference ?: '—' }}</span>
                <span>{{ $po->supplier_name }}</span>
                <span>
                    <span class="status-badge {{ $badgeClass }}">{{ $po->status }}</span>
                </span>
                <span>{{ $po->warehouse_name }}</span>
                <span>
                    <form method="POST" action="{{ route('supply.purchase-orders.update-delivery-date', $po->id) }}" style="display:flex;align-items:center;gap:var(--space-1)">
                        @csrf
                        @method('PATCH')
                        <input
                            type="date"
                            name="delivery_date"
                            value="{{ $po->delivery_date ? \Carbon\Carbon::parse($po->delivery_date)->format('Y-m-d') : '' }}"
                            aria-label="Lieferdatum für {{ $po->order_number }}"
                            style="width:130px;padding:var(--space-1);border:1px solid var(--color-border);border-radius:var(--radius-sm);background:var(--color-surface);color:var(--color-text)"
                        >
                        <button type="submit" class="btn btn-secondary" style="padding:var(--space-1)" title="Lieferdatum speichern" aria-label="Lieferdatum speichern">
                            <i data-lucide="save" width="15" height="15"></i>
                        </button>
                    </form>
                </span>
                <span>
                    <form method="POST" action="{{ route('supply.purchase-orders.toggle-confirmation', $po->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary" style="padding:var(--space-1) var(--space-2);white-space:nowrap">
                            <i data-lucide="{{ $po->confirmed ? 'check-square' : 'square' }}" width="15" height="15"></i>
                            {{ $po->confirmed ? 'Ja' : 'Nein' }}
                        </button>
                    </form>
                </span>
                <span title="{{ $po->comment }}">{{ $po->comment ?: '—' }}</span>
            </div>
        @endforeach
        </div>
        </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
document.querySelectorAll('.purchase-orders-table').forEach((table) => {
    const header = table.querySelector('.overview-header .overview-row');
    const storageKey = 'supply-purchase-order-column-widths-v3';
    const savedWidths = JSON.parse(localStorage.getItem(storageKey) || 'null');

    if (savedWidths) {
        savedWidths.forEach((width, index) => table.style.setProperty(`--po-column-${index}`, `${width}px`));
    }

    table.querySelectorAll('.column-resizer').forEach((resizer) => {
        resizer.addEventListener('pointerdown', (event) => {
            event.preventDefault();
            const index = Array.from(header.children).indexOf(resizer.parentElement);
            const startX = event.clientX;
            const startWidth = header.children[index].getBoundingClientRect().width;

            const resize = (moveEvent) => {
                const width = Math.max(90, startWidth + moveEvent.clientX - startX);
                table.style.setProperty(`--po-column-${index}`, `${width}px`);
            };
            const stopResize = () => {
                document.removeEventListener('pointermove', resize);
                document.removeEventListener('pointerup', stopResize);
                const widths = Array.from(header.children, (column) => Math.round(column.getBoundingClientRect().width));
                localStorage.setItem(storageKey, JSON.stringify(widths));
            };

            document.addEventListener('pointermove', resize);
            document.addEventListener('pointerup', stopResize);
        });
    });
});

const filterPeriod = document.getElementById('period');
const filterValues = document.querySelectorAll('.filter-value');
const updateFilterFields = () => filterValues.forEach((field) => {
    field.hidden = field.dataset.period !== filterPeriod.value;
});
filterPeriod?.addEventListener('change', updateFilterFields);
updateFilterFields();

</script>
@endsection
