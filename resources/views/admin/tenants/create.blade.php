@extends('layouts.admin')

@section('title', 'Neue Firma — Admin')

@section('content')
<div class="page-header">
    <div class="page-title">Neue Firma</div>
    <div class="page-subtitle">Neuen Mandanten anlegen</div>
</div>

<div style="max-width:40rem">
    <div class="card">
        <form method="POST" action="{{ route('admin.tenants.store') }}">
            @csrf

            @if ($errors->any())
                <div class="login-error" style="margin-bottom:var(--space-5)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="field">
                <label for="company">Firma <span class="req">*</span></label>
                <input type="text" id="company" name="company" class="inp" value="{{ old('company') }}" required autocomplete="organization">
            </div>

            <div class="field">
                <label for="name">Ansprechpartner <span class="req">*</span></label>
                <input type="text" id="name" name="name" class="inp" value="{{ old('name') }}" required autocomplete="name">
            </div>

            <div class="field">
                <label for="email">E-Mail des Firmenadmins <span class="req">*</span></label>
                <input type="email" id="email" name="email" class="inp" value="{{ old('email') }}" required autocomplete="email">
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="password">Passwort <span class="req">*</span></label>
                    <input type="password" id="password" name="password" class="inp" required minlength="8" autocomplete="new-password">
                </div>
                <div class="field">
                    <label for="password_confirmation">Passwort wiederholen <span class="req">*</span></label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="inp" required minlength="8" autocomplete="new-password">
                </div>
            </div>

            <div class="field">
                <span class="field-hint">Die Subdomain wird automatisch ausschließlich aus dem Firmennamen erzeugt.</span>
            </div>

            <div class="field">
                <label for="street">Straße und Hausnummer <span class="req">*</span></label>
                <input type="text" id="street" name="street" class="inp" value="{{ old('street') }}" required autocomplete="street-address">
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="zip">PLZ <span class="req">*</span></label>
                    <input type="text" id="zip" name="zip" class="inp" value="{{ old('zip') }}" required autocomplete="postal-code">
                </div>
                <div class="field">
                    <label for="city">Stadt <span class="req">*</span></label>
                    <input type="text" id="city" name="city" class="inp" value="{{ old('city') }}" required autocomplete="address-level2">
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="country">Land <span class="req">*</span></label>
                    <select id="country" name="country" class="inp" required>
                        <option value="DE" {{ old('country', 'DE') === 'DE' ? 'selected' : '' }}>Deutschland</option>
                        <option value="AT" {{ old('country') === 'AT' ? 'selected' : '' }}>Österreich</option>
                        <option value="CH" {{ old('country') === 'CH' ? 'selected' : '' }}>Schweiz</option>
                    </select>
                </div>
                <div class="field">
                    <label for="phone">Telefon <span class="req">*</span></label>
                    <input type="tel" id="phone" name="phone" class="inp" value="{{ old('phone') }}" required autocomplete="tel">
                </div>
            </div>

            <div class="field">
                <label for="plan">Abrechnungstyp <span class="req">*</span></label>
                <select id="plan" name="plan" class="inp" required>
                    <option value="standard" {{ old('plan', 'standard') === 'standard' ? 'selected' : '' }}>Standard</option>
                    <option value="free" {{ old('plan') === 'free' ? 'selected' : '' }}>Free</option>
                </select>
            </div>
            <div class="field">
                <label for="licensed_users">Lizenzierte Benutzer <span class="req">*</span></label>
                <input type="number" id="licensed_users" name="licensed_users" class="inp" min="1" max="1000" value="{{ old('licensed_users', 1) }}" required>
                <span class="field-hint">25 EUR pro Benutzer und Monat. Free ist unbegrenzt.</span>
            </div>

            <div style="display:flex;gap:var(--space-3);margin-top:var(--space-6)">
                <button type="submit" class="btn btn-primary">Firma anlegen</button>
                <a href="{{ route('admin.tenants.index') }}" class="btn btn-secondary">Abbrechen</a>
            </div>
        </form>
    </div>
</div>
@endsection
