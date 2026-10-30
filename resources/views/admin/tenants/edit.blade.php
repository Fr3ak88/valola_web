@extends('layouts.admin')

@section('title', $tenant->company . ' bearbeiten — Admin')

@section('content')
<div class="page-header">
    <div class="page-title">{{ $tenant->company }} bearbeiten</div>
    <div class="page-subtitle">Firmendaten ändern</div>
</div>

<div style="max-width:40rem">
    <div class="card">
        <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="login-error" style="margin-bottom:var(--space-5)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="field">
                <label for="company">Firma <span class="req">*</span></label>
                <input type="text" id="company" name="company" class="inp" value="{{ old('company', $tenant->company) }}" required>
            </div>

            <div class="field">
                <span class="field-hint">Die Subdomain wird aus dem Firmennamen erzeugt: <code>{{ Str::slug($tenant->company) }}.{{ config('tenancy.tenant_domain') }}</code></span>
            </div>

            <div class="field">
                <label for="name">Ansprechpartner <span class="req">*</span></label>
                <input type="text" id="name" name="name" class="inp" value="{{ old('name', $tenant->name) }}" required>
            </div>

            <div class="field">
                <label for="street">Straße und Hausnummer <span class="req">*</span></label>
                <input type="text" id="street" name="street" class="inp" value="{{ old('street', $tenant->street) }}" required>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="zip">PLZ <span class="req">*</span></label>
                    <input type="text" id="zip" name="zip" class="inp" value="{{ old('zip', $tenant->zip) }}" required>
                </div>
                <div class="field">
                    <label for="city">Stadt <span class="req">*</span></label>
                    <input type="text" id="city" name="city" class="inp" value="{{ old('city', $tenant->city) }}" required>
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="country">Land <span class="req">*</span></label>
                    <select id="country" name="country" class="inp" required>
                        <option value="DE" {{ old('country', $tenant->country) === 'DE' ? 'selected' : '' }}>Deutschland</option>
                        <option value="AT" {{ old('country', $tenant->country) === 'AT' ? 'selected' : '' }}>Österreich</option>
                        <option value="CH" {{ old('country', $tenant->country) === 'CH' ? 'selected' : '' }}>Schweiz</option>
                    </select>
                </div>
                <div class="field">
                    <label for="phone">Telefon <span class="req">*</span></label>
                    <input type="tel" id="phone" name="phone" class="inp" value="{{ old('phone', $tenant->phone) }}" required>
                </div>
            </div>

            <div class="field">
                <label for="plan">Abrechnungstyp <span class="req">*</span></label>
                <select id="plan" name="plan" class="inp" required>
                    <option value="free" {{ old('plan', $tenant->billingUser->plan) === 'free' ? 'selected' : '' }}>Free</option>
                    <option value="standard" {{ old('plan', $tenant->billingUser->plan) === 'standard' ? 'selected' : '' }}>Standard</option>
                </select>
            </div>
            <div class="field">
                <label for="licensed_users">Lizenzierte Benutzer <span class="req">*</span></label>
                <input type="number" id="licensed_users" name="licensed_users" class="inp" min="1" max="1000" value="{{ old('licensed_users', $tenant->billingUser->licensed_users ?? 1) }}" required>
                <span class="field-hint">25 EUR pro Benutzer und Monat. Free ist unbegrenzt.</span>
            </div>

            <div style="display:flex;gap:var(--space-3);margin-top:var(--space-6)">
                <button type="submit" class="btn btn-primary">Speichern</button>
                <a href="{{ route('admin.tenants.show', $tenant) }}" class="btn btn-secondary">Abbrechen</a>
            </div>
        </form>
    </div>

    <div class="card" style="margin-top:var(--space-5)">
        <div class="card-header" style="font-weight:600;margin-bottom:var(--space-4)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:6px;vertical-align:middle"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            IMAP-Einstellungen (Support-E-Mails)
        </div>

        <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}">
            @csrf
            @method('PUT')

            <div class="field">
                <label for="imap_host">IMAP Server</label>
                <input type="text" id="imap_host" name="imap_host" class="inp" value="{{ old('imap_host', $tenant->imap_host) }}" placeholder="imap.example.com">
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="imap_port">Port</label>
                    <input type="number" id="imap_port" name="imap_port" class="inp" value="{{ old('imap_port', $tenant->imap_port ?? 993) }}">
                </div>
                <div class="field">
                    <label for="imap_encryption">Verschlüsselung</label>
                    <select id="imap_encryption" name="imap_encryption" class="inp">
                        <option value="ssl" {{ old('imap_encryption', $tenant->imap_encryption ?? 'ssl') === 'ssl' ? 'selected' : '' }}>SSL</option>
                        <option value="tls" {{ old('imap_encryption', $tenant->imap_encryption) === 'tls' ? 'selected' : '' }}>TLS</option>
                        <option value="" {{ old('imap_encryption', $tenant->imap_encryption) === '' ? 'selected' : '' }}>Keine</option>
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="imap_username">Benutzername</label>
                <input type="text" id="imap_username" name="imap_username" class="inp" value="{{ old('imap_username', $tenant->imap_username) }}" placeholder="support@domain.de">
            </div>

            <div class="field">
                <label for="imap_password">Passwort</label>
                <input type="password" id="imap_password" name="imap_password" class="inp" value="{{ old('imap_password') }}" placeholder="{{ $tenant->imap_password ? '••••••••' : '' }}">
            </div>

            <div class="field">
                <label for="imap_folder">Ordner</label>
                <input type="text" id="imap_folder" name="imap_folder" class="inp" value="{{ old('imap_folder', $tenant->imap_folder ?? 'INBOX') }}">
            </div>

            <div class="field">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                    <input type="checkbox" name="imap_active" value="1" {{ old('imap_active', $tenant->imap_active) ? 'checked' : '' }} style="width:auto">
                    IMAP-Polling aktivieren
                </label>
            </div>

            @if($tenant->imap_last_check)
                <p style="color:var(--text-muted);font-size:0.85rem;margin-top:var(--space-2)">
                    Letzte Prüfung: {{ $tenant->imap_last_check->format('d.m.Y H:i') }} Uhr
                </p>
            @endif

            <div style="display:flex;gap:var(--space-3);margin-top:var(--space-4)">
                <button type="submit" class="btn btn-primary">IMAP speichern</button>
            </div>
        </form>
    </div>
</div>
@endsection
