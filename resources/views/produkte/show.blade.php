@extends('layouts.app')

@section('title', $produkt->name)

@section('content')
@php
    $tabs = [
        'allgemein' => ['Allgemein', 'package'],
        'beschreibungen' => ['Beschreibungen', 'align-left'],
        'sonstiges' => ['Sonstiges', 'settings-2'],
        'eigene-felder' => ['Eigene Felder', 'list-plus'],
    ];
@endphp

<style>
    .product-tabs{display:flex;gap:var(--space-1);margin-bottom:var(--space-6);padding:var(--space-2);overflow-x:auto;border:1px solid var(--color-border);border-radius:var(--radius-xl);background:var(--color-surface)}.product-tab{display:flex;align-items:center;gap:var(--space-2);padding:var(--space-2) var(--space-3);border:0;border-radius:var(--radius-md);background:transparent;color:var(--color-text-muted);font-size:var(--text-sm);white-space:nowrap}.product-tab:hover{background:var(--color-surface-dynamic);color:var(--color-text)}.product-tab.active{background:var(--color-primary-highlight);color:var(--color-primary);font-weight:600}.product-tab-panel[hidden]{display:none}.product-placeholder{padding:var(--space-10) var(--space-6);border:1px dashed var(--color-border);border-radius:var(--radius-lg);color:var(--color-text-muted);text-align:center}
</style>

<div class="page-header">
    <a href="{{ route('produkte.index') }}" class="btn btn-sm btn-ghost" style="margin-bottom:var(--space-3)">
        <i data-lucide="arrow-left" width="14" height="14"></i> Zurück
    </a>
    <div class="page-title">{{ $produkt->name }}</div>
    <div class="page-subtitle">{{ $produkt->artikelnummer }}</div>
    <div style="margin-left:auto;display:flex;gap:var(--space-3)">
        <a href="{{ route('produkte.edit', $produkt) }}" class="btn btn-secondary">
            <i data-lucide="pencil" width="16" height="16"></i> Bearbeiten
        </a>
        <form method="POST" action="{{ route('produkte.destroy', $produkt) }}" onsubmit="return confirm('Produkt wirklich löschen?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">
                <i data-lucide="trash-2" width="16" height="16"></i> Löschen
            </button>
        </form>
    </div>
</div>

<div class="product-tabs" role="tablist" aria-label="Produktbereiche">
    @foreach($tabs as $key => [$label, $icon])
        <button class="product-tab {{ $key === 'allgemein' ? 'active' : '' }}" type="button" role="tab" data-product-tab="{{ $key }}" aria-selected="{{ $key === 'allgemein' ? 'true' : 'false' }}"><i data-lucide="{{ $icon }}" width="15" height="15"></i>{{ $label }}</button>
    @endforeach
</div>

<section class="product-tab-panel" data-product-panel="allgemein">
<div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(14rem,20rem);gap:var(--space-6);max-width:64rem">
    <div style="display:flex;flex-direction:column;gap:var(--space-6)">
        <div class="card">
            <div class="card-title"><i data-lucide="package" width="16" height="16"></i> Produktdetails</div>

            <div class="form-grid">
                <div class="field">
                    <label>Artikelnummer</label>
                    <div style="padding:var(--space-3) 0;font-family:var(--font-mono);font-weight:600">{{ $produkt->artikelnummer }}</div>
                </div>
                <div class="field">
                    <label>EAN / GTIN</label>
                    <div style="padding:var(--space-3) 0;font-family:var(--font-mono)">{{ $produkt->ean ?? '—' }}</div>
                </div>
            </div>

            <div class="field">
                <label>Produktname</label>
                <div style="padding:var(--space-3) 0">{{ $produkt->name }}</div>
            </div>

            <div class="field">
                <label>Produktart</label>
                <div style="padding:var(--space-3) 0">{{ ['gueter' => 'Güter', 'dienstleistung' => 'Dienstleistung', 'kombination' => 'Kombination'][$produkt->produktart] ?? 'Güter' }}</div>
            </div>

        </div>

        <div class="card">
            <div class="card-title"><i data-lucide="euro" width="16" height="16"></i> Preis & Steuer</div>

            <div class="field">
                <label>Einzelpreis (netto)</label>
                <div style="padding:var(--space-3) 0;font-size:var(--text-lg);font-weight:600;font-family:var(--font-mono)">{{ number_format($produkt->einzelpreis, 2, ',', '.') }} €</div>
            </div>

            <div class="field">
                <label>Steuersatz</label>
                <div style="padding:var(--space-3) 0">{{ number_format($produkt->steuersatz, 0, ',', '.') }} %</div>
            </div>

            <div class="field">
                <label>Bruttopreis</label>
                <div style="padding:var(--space-3) 0;font-size:var(--text-lg);font-weight:600;font-family:var(--font-mono)">{{ number_format($produkt->einzelpreis * (1 + $produkt->steuersatz / 100), 2, ',', '.') }} €</div>
            </div>

            <div class="field">
                <label>Einheit</label>
                <div style="padding:var(--space-3) 0">{{ $produkt->einheit }}</div>
            </div>
        </div>

    </div>

    <div style="display:grid;grid-template-columns:minmax(5rem,1fr) auto;gap:var(--space-3);align-items:start;align-self:start">
        @if($produkt->images)
        <div class="card">
            <div class="card-title"><i data-lucide="images" width="16" height="16"></i> Produktbilder</div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(5rem,1fr));gap:var(--space-3)">
                @foreach($produkt->images as $index => $image)
                    <a href="{{ route('produkte.images.show', [$produkt, $index]) }}" target="_blank" rel="noopener" style="aspect-ratio:1;overflow:hidden;border:1px solid var(--color-border);border-radius:var(--radius-md);background:var(--color-surface-2)"><img src="{{ route('produkte.images.show', [$produkt, $index]) }}" alt="Produktbild von {{ $produkt->name }}" style="width:100%;height:100%;object-fit:cover"></a>
                @endforeach
            </div>
        </div>
        @endif

        <div class="card">
            <div class="card-title"><i data-lucide="toggle-left" width="16" height="16"></i> Status</div>
            <div style="padding:var(--space-3) 0">
                <span class="status-badge {{ $produkt->isActive() ? 'status-ok' : 'status-pending' }}">
                    {{ $produkt->isActive() ? 'Aktiv' : 'Inaktiv' }}
                </span>
            </div>
        </div>
    </div>
</div>
</section>

<section class="product-tab-panel" data-product-panel="beschreibungen" hidden>
    <div class="card" style="max-width:64rem">
        <div class="card-title"><i data-lucide="align-left" width="16" height="16"></i> Beschreibungen</div>
        @if($produkt->kurzbeschreibung)
            <div class="field"><label>Kurzbeschreibung</label><div style="padding:var(--space-3) 0;color:var(--color-text-muted)">{{ $produkt->kurzbeschreibung }}</div></div>
        @endif
        @if($produkt->beschreibung)
            <div class="field"><label>Beschreibung</label><div style="padding:var(--space-3) 0;color:var(--color-text-muted)">{{ $produkt->beschreibung }}</div></div>
        @endif
        @if(! $produkt->kurzbeschreibung && ! $produkt->beschreibung)
            <div class="product-placeholder">Für dieses Produkt wurden noch keine Beschreibungen hinterlegt.</div>
        @endif
    </div>
</section>

@foreach(['sonstiges' => 'Weitere Produkteinstellungen werden hier ergänzt.', 'eigene-felder' => 'Eigene Felder können hier nach der Konfiguration gepflegt werden.'] as $key => $message)
    <section class="product-tab-panel" data-product-panel="{{ $key }}" hidden><div class="product-placeholder"><i data-lucide="{{ $tabs[$key][1] }}" width="24" height="24" style="margin:0 auto var(--space-3);color:var(--color-text-faint)"></i>{{ $message }}</div></section>
@endforeach

@push('scripts')
<script>
document.querySelectorAll('[data-product-tab]').forEach(button => button.addEventListener('click', () => {
    const tab = button.dataset.productTab;
    document.querySelectorAll('[data-product-tab]').forEach(item => { item.classList.toggle('active', item === button); item.setAttribute('aria-selected', String(item === button)); });
    document.querySelectorAll('[data-product-panel]').forEach(panel => panel.hidden = panel.dataset.productPanel !== tab);
    lucide.createIcons();
}));
</script>
@endpush
@endsection
