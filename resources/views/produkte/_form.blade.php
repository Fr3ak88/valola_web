@php
    $activeTab = old('active_tab', 'allgemein');
    $tabs = [
        'allgemein' => ['Allgemein', 'package'],
        'beschreibungen' => ['Beschreibungen', 'align-left'],
        'sonstiges' => ['Sonstiges', 'settings-2'],
        'eigene-felder' => ['Eigene Felder', 'list-plus'],
    ];
@endphp

<style>
    .product-tabs{display:flex;gap:var(--space-1);margin-bottom:var(--space-6);padding:var(--space-2);overflow-x:auto;border:1px solid var(--color-border);border-radius:var(--radius-xl);background:var(--color-surface)}.product-tab{display:flex;align-items:center;gap:var(--space-2);padding:var(--space-2) var(--space-3);border:0;border-radius:var(--radius-md);background:transparent;color:var(--color-text-muted);font-size:var(--text-sm);white-space:nowrap}.product-tab:hover{background:var(--color-surface-dynamic);color:var(--color-text)}.product-tab.active{background:var(--color-primary-highlight);color:var(--color-primary);font-weight:600}.product-tab-panel[hidden]{display:none}.product-tab-grid{display:grid;grid-template-columns:minmax(0,2fr) minmax(16rem,1fr);gap:var(--space-6);width:100%}.product-file-grid{display:grid;grid-template-columns:1fr;gap:var(--space-6);width:100%}.product-form-stack{display:flex;flex-direction:column;gap:var(--space-6)}.product-placeholder{padding:var(--space-10) var(--space-6);border:1px dashed var(--color-border);border-radius:var(--radius-lg);color:var(--color-text-muted);text-align:center}.product-images-card{width:100%;max-width:none}.product-images{display:grid;grid-template-columns:repeat(auto-fill,7rem);gap:var(--space-3);margin-top:var(--space-5)}.product-image{position:relative;aspect-ratio:1;overflow:hidden;border:1px solid var(--color-border);border-radius:var(--radius-md);background:var(--color-surface-2)}.product-image-preview{display:block;width:100%;height:100%;padding:0;border:0;background:transparent;cursor:zoom-in}.product-image-remove{position:absolute;top:var(--space-1);right:var(--space-1)}.product-image img{width:100%;height:100%;object-fit:cover}.product-image-overlay{position:fixed;z-index:200;inset:0;display:grid;place-items:center;padding:var(--space-6);background:rgb(0 0 0 / .7)}.product-image-overlay[hidden]{display:none}.product-image-dialog{position:relative;max-width:min(90vw,70rem);max-height:90vh}.product-image-dialog img{display:block;max-width:100%;max-height:90vh;border-radius:var(--radius-lg)}.product-image-overlay-close{position:absolute;top:var(--space-2);right:var(--space-2)}.product-delete-dialog{width:min(100%,26rem);padding:var(--space-6);border-radius:var(--radius-xl);background:var(--color-surface);box-shadow:var(--shadow-lg)}.product-delete-actions{display:flex;justify-content:flex-end;gap:var(--space-3);margin-top:var(--space-5)}@media(max-width:900px){.product-tab-grid{grid-template-columns:1fr}}
</style>

@if ($errors->any())
    <div class="alert alert-error"><i data-lucide="alert-triangle" width="18" height="18" class="alert-icon"></i><div><div class="alert-title">Produkt konnte nicht gespeichert werden</div><div class="alert-text">{{ $errors->first() }}</div></div></div>
@endif

<input type="hidden" id="active_tab" name="active_tab" value="{{ $activeTab }}">
<div class="product-tabs" role="tablist" aria-label="Produktbereiche">
    @foreach($tabs as $key => [$label, $icon])
        <button class="product-tab {{ $activeTab === $key ? 'active' : '' }}" type="button" role="tab" data-product-tab="{{ $key }}" aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}"><i data-lucide="{{ $icon }}" width="15" height="15"></i>{{ $label }}</button>
    @endforeach
</div>

<section class="product-tab-panel" data-product-panel="allgemein" {{ $activeTab !== 'allgemein' ? 'hidden' : '' }}>
    <div class="product-tab-grid">
        <div class="product-form-stack">
            <div class="card">
                <div class="card-title"><i data-lucide="package" width="16" height="16"></i> Stammdaten</div>
                <div class="form-grid">
                    <div class="field"><label for="artikelnummer">Artikelnummer <span class="req">*</span></label><input type="text" id="artikelnummer" name="artikelnummer" class="inp" value="{{ old('artikelnummer', $produkt?->artikelnummer) }}" required placeholder="z.B. ART-0001"></div>
                    <div class="field"><label for="ean">EAN / GTIN</label><input type="text" id="ean" name="ean" class="inp" value="{{ old('ean', $produkt?->ean) }}" placeholder="z.B. 4006381333931"></div>
                </div>
                <div class="field"><label for="name">Produktname <span class="req">*</span></label><input type="text" id="name" name="name" class="inp" value="{{ old('name', $produkt?->name) }}" required></div>
                <div class="field"><label for="produktart">Produktart <span class="req">*</span></label><select id="produktart" name="produktart" class="inp" required>@foreach(['gueter' => 'Güter', 'dienstleistung' => 'Dienstleistung', 'kombination' => 'Kombination'] as $value => $label)<option value="{{ $value }}" {{ old('produktart', $produkt?->produktart ?? 'gueter') === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
                <div class="field"><label for="service_action">Servicefolgeauftrag</label><select id="service_action" name="service_action" class="inp"><option value="">Keiner</option><option value="maintenance" @selected(old('service_action', $produkt?->service_action) === 'maintenance')>Wartung anlegen</option><option value="field_service" @selected(old('service_action', $produkt?->service_action) === 'field_service')>Außendienst anlegen</option></select><div class="field-hint">Wird bei der Rechnungserstellung aus einem Auftrag automatisch angelegt.</div></div>
            </div>
        </div>
        <div class="product-form-stack">
            <div class="card">
                <div class="card-title"><i data-lucide="euro" width="16" height="16"></i> Preis & Steuer</div>
                <div class="field"><label for="einzelpreis">Einzelpreis (netto) <span class="req">*</span></label><input type="number" id="einzelpreis" name="einzelpreis" class="inp" value="{{ old('einzelpreis', $produkt?->einzelpreis ?? '0.00') }}" step="0.01" min="0" required></div>
                <div class="field"><label for="steuersatz">Steuersatz (%) <span class="req">*</span></label><select id="steuersatz" name="steuersatz" class="inp" required>@foreach([19, 7, 0] as $rate)<option value="{{ $rate }}" {{ old('steuersatz', $produkt?->steuersatz ?? '19') == $rate ? 'selected' : '' }}>{{ $rate }}%</option>@endforeach</select></div>
                <div class="field"><label for="einheit">Einheit</label><select id="einheit" name="einheit" class="inp">@foreach(['Stück', 'Stunde'] as $einheit)<option value="{{ $einheit }}" {{ old('einheit', $produkt?->einheit ?? 'Stück') === $einheit ? 'selected' : '' }}>{{ $einheit }}</option>@endforeach</select></div>
            </div>
            <div class="card"><div class="card-title"><i data-lucide="toggle-left" width="16" height="16"></i> Status</div><div class="field"><label for="status">Status</label><select id="status" name="status" class="inp"><option value="active" {{ old('status', $produkt?->status ?? 'active') === 'active' ? 'selected' : '' }}>Aktiv</option><option value="inactive" {{ old('status', $produkt?->status) === 'inactive' ? 'selected' : '' }}>Inaktiv</option></select></div></div>
        </div>
    </div>
</section>

<section class="product-tab-panel" data-product-panel="beschreibungen" {{ $activeTab !== 'beschreibungen' ? 'hidden' : '' }}>
    <div class="product-form-stack" style="width:100%">
        <div class="card"><div class="card-title"><i data-lucide="text" width="16" height="16"></i> Kurzbeschreibung</div><div class="field"><label for="kurzbeschreibung">Kurzbeschreibung</label><textarea id="kurzbeschreibung" name="kurzbeschreibung" class="inp" rows="3" maxlength="500" placeholder="Kurze Zusammenfassung des Produkts.">{{ old('kurzbeschreibung', $produkt?->kurzbeschreibung) }}</textarea><div class="field-hint">Maximal 500 Zeichen.</div></div></div>
        <div class="card"><div class="card-title"><i data-lucide="align-left" width="16" height="16"></i> Produktbeschreibung</div><div class="field"><label for="beschreibung">Beschreibung</label><textarea id="beschreibung" name="beschreibung" class="inp" rows="12" placeholder="Beschreibe das Produkt für interne Zwecke oder Verkaufskanäle.">{{ old('beschreibung', $produkt?->beschreibung) }}</textarea></div></div>
    </div>
</section>

@foreach(['sonstiges' => 'Weitere Produkteinstellungen werden hier ergänzt.', 'eigene-felder' => 'Eigene Felder können hier nach der Konfiguration gepflegt werden.'] as $key => $message)
    <section class="product-tab-panel" data-product-panel="{{ $key }}" {{ $activeTab !== $key ? 'hidden' : '' }}><div class="product-placeholder"><i data-lucide="{{ $tabs[$key][1] }}" width="24" height="24" style="margin:0 auto var(--space-3);color:var(--color-text-faint)"></i>{{ $message }}</div></section>
@endforeach

<div style="display:flex;justify-content:flex-end;margin-top:var(--space-6);width:100%"><button type="submit" class="btn btn-primary"><i data-lucide="save" width="16" height="16"></i> {{ $submitLabel }}</button></div>

@push('scripts')
<script>
document.querySelectorAll('[data-product-tab]').forEach(button => button.addEventListener('click', () => {
    const tab = button.dataset.productTab;
    document.querySelectorAll('[data-product-tab]').forEach(item => { item.classList.toggle('active', item === button); item.setAttribute('aria-selected', String(item === button)); });
    document.querySelectorAll('[data-product-panel]').forEach(panel => panel.hidden = panel.dataset.productPanel !== tab);
    document.getElementById('active_tab').value = tab;
    lucide.createIcons();
}));

</script>
@endpush
