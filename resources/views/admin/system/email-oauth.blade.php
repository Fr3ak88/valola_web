@extends('layouts.admin')

@section('title', 'E-Mail OAuth — Admin')

@section('content')
<div class="page-header">
    <div class="page-title">E-Mail OAuth</div>
    <div class="page-subtitle">Zentrale Zugangsdaten für die Kontoverbindung von Kunden</div>
</div>

<div class="alert alert-info" style="margin-bottom:var(--space-6)">
    <i data-lucide="info" width="18" height="18" class="alert-icon"></i>
    <div><div class="alert-title">Redirect-URIs</div><div class="alert-text">Google und Microsoft benötigen jeweils diese Callback-URI: <code>{{ rtrim(config('app.url'), '/') }}/oauth/email-client/google/callback</code> beziehungsweise <code>{{ rtrim(config('app.url'), '/') }}/oauth/email-client/microsoft/callback</code></div></div>
</div>

<form method="POST" action="{{ route('admin.system.email-oauth.update') }}" style="width:100%">
    @csrf
    @method('PUT')

    <div class="card">
        <div class="card-title"><i data-lucide="chrome" width="16" height="16"></i> Google</div>
        <div class="form-grid">
            <div class="field form-full"><label for="google_client_id">Client-ID</label><input id="google_client_id" name="google_client_id" type="text" class="inp" value="{{ old('google_client_id', $providers['google']->client_id ?? '') }}" placeholder="Google OAuth 2.0 Client-ID"></div>
            <div class="field form-full"><label for="google_client_secret">Client-Secret</label><input id="google_client_secret" name="google_client_secret" type="password" class="inp" placeholder="{{ ($providers['google']->client_secret ?? null) ? 'Gespeichert, leer lassen zum Beibehalten' : 'Google Client-Secret' }}"></div>
        </div>
    </div>

    <div class="card" style="margin-top:var(--space-6)">
        <div class="card-title"><i data-lucide="windows" width="16" height="16"></i> Microsoft</div>
        <div class="form-grid">
            <div class="field form-full"><label for="microsoft_client_id">Client-ID</label><input id="microsoft_client_id" name="microsoft_client_id" type="text" class="inp" value="{{ old('microsoft_client_id', $providers['microsoft']->client_id ?? '') }}" placeholder="Microsoft Entra Application (Client)-ID"></div>
            <div class="field form-full"><label for="microsoft_client_secret">Client-Secret</label><input id="microsoft_client_secret" name="microsoft_client_secret" type="password" class="inp" placeholder="{{ ($providers['microsoft']->client_secret ?? null) ? 'Gespeichert, leer lassen zum Beibehalten' : 'Microsoft Client-Secret' }}"></div>
            <div class="field"><label for="microsoft_client_secret_expires_at">Ablaufdatum des Client-Secrets</label><input id="microsoft_client_secret_expires_at" name="microsoft_client_secret_expires_at" type="date" class="inp" value="{{ old('microsoft_client_secret_expires_at', ($providers['microsoft']->client_secret_expires_at ?? null)?->toDateString()) }}"><div class="field-hint">30 Tage vor Ablauf erhalten Superadmins automatisch eine Erinnerung.</div></div>
        </div>
    </div>

    <div style="display:flex;justify-content:flex-end;margin-top:var(--space-6)"><button type="submit" class="btn btn-primary"><i data-lucide="save" width="16" height="16"></i> Speichern</button></div>
</form>
@endsection
