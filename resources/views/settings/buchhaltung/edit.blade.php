@extends('layouts.app')

@section('title', __('billing.accounting_settings'))

@section('content')
@include('settings._navigation', ['activeSettingsTab' => 'buchhaltung'])

<form method="POST" action="{{ route('buchhaltung-settings.update') }}">
        @csrf
        @method('PUT')
    <div class="card">
        <div class="card-title"><i data-lucide="calculator" width="16" height="16"></i> {{ __('billing.small_business_rule') }}</div>
        <p class="field-hint" style="margin:var(--space-3) 0 var(--space-5)">
            Aktiviere diese Option, wenn dein Unternehmen die Kleinunternehmerregelung nach § 19 UStG anwendet.
        </p>
        <input type="hidden" name="kleinunternehmer" value="0">
        <label style="display:flex;align-items:flex-start;gap:var(--space-3);cursor:pointer">
            <input type="checkbox" name="kleinunternehmer" value="1" @checked(old('kleinunternehmer', $tenant->kleinunternehmer)) style="margin-top:0.25rem">
            <span>
                <strong>Kleinunternehmerregelung aktivieren</strong>
                <span class="field-hint" style="display:block;margin-top:var(--space-1)">Neue Aufträge und Rechnungen werden ohne Umsatzsteuer erstellt. Der Hinweis gemäß § 19 UStG wird auf den Belegen ausgegeben.</span>
            </span>
        </label>
    </div>

    <div class="card" style="margin-top:var(--space-6)">
        <div class="card-title"><i data-lucide="landmark" width="16" height="16"></i> {{ __('billing.accounting_accounts') }}</div>
        <p class="field-hint" style="margin:var(--space-3) 0 var(--space-5)">Diese Konten stehen bei Produkten als Ertrags- und Aufwandskonto zur Auswahl.</p>
        <div id="accounts" style="display:grid;gap:var(--space-3)">
            @forelse(old('buchungskonten', $tenant->buchungskonten ?: [['nummer' => '8400', 'bezeichnung' => 'Erlöse 19 % USt']]) as $index => $konto)
            <div style="display:grid;grid-template-columns:9rem 1fr 9rem auto;gap:var(--space-3);align-items:end">
                <div class="field" style="margin:0"><label>Konto</label><input class="inp" name="buchungskonten[{{ $index }}][nummer]" value="{{ $konto['nummer'] }}" placeholder="z. B. 8400"></div>
                <div class="field" style="margin:0"><label>Bezeichnung</label><input class="inp" name="buchungskonten[{{ $index }}][bezeichnung]" value="{{ $konto['bezeichnung'] }}" placeholder="z. B. Erlöse 19 % USt"></div>
                <div class="field" style="margin:0"><label>Art</label><select class="inp" name="buchungskonten[{{ $index }}][art]"><option value="ertrag" @selected(($konto['art'] ?? 'ertrag') === 'ertrag')>Ertrag</option><option value="aufwand" @selected(($konto['art'] ?? '') === 'aufwand')>Aufwand</option><option value="bilanz" @selected(($konto['art'] ?? '') === 'bilanz')>Bilanz</option></select></div>
                <button type="button" class="btn btn-danger" onclick="this.parentElement.remove()" aria-label="Konto entfernen"><i data-lucide="trash-2" width="16" height="16"></i></button>
            </div>
            @empty
            @endforelse
        </div>
        <button type="button" class="btn btn-secondary" style="margin-top:var(--space-4)" onclick="addAccount()"><i data-lucide="plus" width="16" height="16"></i> Konto hinzufügen</button>
    </div>
    <div style="margin-top:var(--space-5)"><button type="submit" class="btn btn-primary"><i data-lucide="save" width="16" height="16"></i> {{ __('billing.save') }}</button></div>
</form>
<script>
let accountIndex = {{ count(old('buchungskonten', $tenant->buchungskonten ?: [['nummer' => '8400']])) }};
function addAccount() {
    document.getElementById('accounts').insertAdjacentHTML('beforeend', `<div style="display:grid;grid-template-columns:9rem 1fr 9rem auto;gap:var(--space-3);align-items:end"><div class="field" style="margin:0"><label>Konto</label><input class="inp" name="buchungskonten[${accountIndex}][nummer]" placeholder="z. B. 8400"></div><div class="field" style="margin:0"><label>Bezeichnung</label><input class="inp" name="buchungskonten[${accountIndex}][bezeichnung]" placeholder="z. B. Erlöse 19 % USt"></div><div class="field" style="margin:0"><label>Art</label><select class="inp" name="buchungskonten[${accountIndex}][art]"><option value="ertrag">Ertrag</option><option value="aufwand">Aufwand</option><option value="bilanz">Bilanz</option></select></div><button type="button" class="btn btn-danger" onclick="this.parentElement.remove()" aria-label="Konto entfernen"><i data-lucide="trash-2" width="16" height="16"></i></button></div>`);
    accountIndex++;
    lucide.createIcons();
}
</script>
@endsection
