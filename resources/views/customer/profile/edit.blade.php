@extends('layouts.customer')

@section('title', 'Mein Profil')

@section('content')
<div class="page-header">
    <div class="page-title">Mein Profil</div>
    <div class="page-subtitle">Persönliche Daten verwalten</div>
</div>

<div class="card" style="max-width: 48rem; margin: 0 auto">
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-error">
                <i data-lucide="alert-circle" width="18" height="18" class="alert-icon"></i>
                <div>
                    <div class="alert-title">Bitte korrigieren Sie folgende Fehler:</div>
                    <ul class="list-disc list-inside mt-1 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('customer.profile.update') }}">
            @csrf

            <div class="card-header" style="margin-bottom:var(--space-4);padding-bottom:var(--space-4);border-bottom:1px solid var(--color-border)">
                <div class="card-title">Persönliche Daten</div>
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>Name <span class="req">*</span></label>
                <input type="text" name="name" class="inp" value="{{ old('name', $customer->name) }}" required autocomplete="name">
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>E-Mail <span class="req">*</span></label>
                <input type="email" name="email" class="inp" value="{{ old('email', $customer->email) }}" required autocomplete="email">
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>Telefon</label>
                <input type="tel" name="phone" class="inp" value="{{ old('phone', $customer->phone) }}" autocomplete="tel">
            </div>

            <div class="card-header" style="margin:var(--space-6) 0 var(--space-4);padding-bottom:var(--space-4);border-bottom:1px solid var(--color-border)">
                <div class="card-title">Adressdaten</div>
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>Firma</label>
                <input type="text" name="company" class="inp" value="{{ old('company', $customer->company) }}" autocomplete="organization">
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>Straße & Hausnummer</label>
                <input type="text" name="street" class="inp" value="{{ old('street', $customer->street) }}" autocomplete="street-address">
            </div>

            <div class="mobile-stack" style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4);margin-bottom:var(--space-4)">
                <div class="field" style="margin-bottom:0">
                    <label>PLZ</label>
                    <input type="text" name="zip" class="inp" value="{{ old('zip', $customer->zip) }}" autocomplete="postal-code">
                </div>
                <div class="field" style="margin-bottom:0">
                    <label>Stadt</label>
                    <input type="text" name="city" class="inp" value="{{ old('city', $customer->city) }}" autocomplete="address-level2">
                </div>
            </div>

            <div class="mobile-stack" style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)">
                <div class="field" style="margin-bottom:0">
                    <label>Land</label>
                    <select name="country" class="inp">
                        <option value="DE" {{ old('country', $customer->country ?? 'DE') === 'DE' ? 'selected' : '' }}>Deutschland</option>
                        <option value="AT" {{ old('country', $customer->country) === 'AT' ? 'selected' : '' }}>Österreich</option>
                        <option value="CH" {{ old('country', $customer->country) === 'CH' ? 'selected' : '' }}>Schweiz</option>
                    </select>
                </div>
                <div class="field" style="margin-bottom:0">
                    <label>&nbsp;</label>
                    <div style="display:flex;gap:var(--space-2)">
                        <button type="submit" class="btn btn-primary" style="width:100%">
                            <i data-lucide="save" width="16" height="16"></i> Speichern
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <div style="margin-top:var(--space-6);padding-top:var(--space-6);border-top:1px solid var(--color-border)">
            <div class="card-title" style="margin-bottom:var(--space-4)">Passwort ändern</div>

            <form method="POST" action="{{ route('customer.profile.password') }}">
                @csrf

                <div class="field" style="margin-bottom:var(--space-4)">
                    <label>Aktuelles Passwort <span class="req">*</span></label>
                    <input type="password" name="current_password" class="inp" required autocomplete="current-password">
                </div>

                <div class="field" style="margin-bottom:var(--space-4)">
                    <label>Neues Passwort <span class="req">*</span></label>
                    <input type="password" name="password" class="inp" required minlength="8" autocomplete="new-password">
                </div>

                <div class="field" style="margin-bottom:var(--space-4)">
                    <label>Neues Passwort bestätigen <span class="req">*</span></label>
                    <input type="password" name="password_confirmation" class="inp" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-secondary">
                    <i data-lucide="lock" width="16" height="16"></i> Passwort ändern
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
