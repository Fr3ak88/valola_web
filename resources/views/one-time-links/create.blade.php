@extends('layouts.app')

@section('title', 'OneTimeLink erstellen')

@section('content')
<div class="page-header"><div class="page-title">OneTimeLink erstellen</div><div class="page-subtitle">Die Daten werden verschlüsselt gespeichert und nach dem ersten Abruf unzugänglich.</div></div>
<form method="POST" action="{{ route('otl.store') }}" class="card" style="max-width:48rem">
    @csrf
    <div class="field"><label for="otl-title">Bezeichnung <span class="req">*</span></label><input class="inp" id="otl-title" name="title" value="{{ old('title') }}" placeholder="z. B. VPN-Zugang für Muster GmbH" required></div>
    <div class="form-grid"><div class="field"><label for="otl-category">Art</label><select class="inp" id="otl-category" name="category">@foreach($categories as $value => $label)<option value="{{ $value }}" @selected(old('category', 'password') === $value)>{{ $label }}</option>@endforeach</select></div><div class="field"><label for="otl-expires">Gültig bis <span class="req">*</span></label><input class="inp" id="otl-expires" type="datetime-local" name="expires_at" value="{{ old('expires_at', now()->addDay()->format('Y-m-d\TH:i')) }}" required></div></div>
    <div class="form-grid"><div class="field"><label for="otl-guest-name">Gastname</label><input class="inp" id="otl-guest-name" name="guest_name" value="{{ old('guest_name') }}" placeholder="z. B. Max Mustermann" autocomplete="off"></div><div class="field"><label for="otl-guest-email">Gast-E-Mail</label><input class="inp" id="otl-guest-email" type="email" name="guest_email" value="{{ old('guest_email') }}" placeholder="gast@example.com" autocomplete="email"></div></div>
    <label style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-5);font-size:var(--text-sm)"><input type="checkbox" name="send_to_guest" value="1" @checked(old('send_to_guest'))> Direkt an den Gast per E-Mail senden</label>
    <div class="form-grid"><div class="field"><label for="otl-username">Benutzername</label><input class="inp" id="otl-username" name="username" value="{{ old('username') }}" autocomplete="off"></div><div class="field"><label for="otl-url">Ziel-URL</label><input class="inp" id="otl-url" type="url" name="url" value="{{ old('url') }}" placeholder="https://" autocomplete="off"></div></div>
    <div class="field"><label for="otl-secret">Passwort oder geheimer Wert <span class="req">*</span></label><textarea class="inp" id="otl-secret" name="secret" rows="4" required autocomplete="new-password">{{ old('secret') }}</textarea></div>
    <div class="field"><label for="otl-note">Hinweis</label><textarea class="inp" id="otl-note" name="note" rows="3">{{ old('note') }}</textarea></div>
    @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
    <div style="display:flex;gap:var(--space-3);margin-top:var(--space-6)"><button class="btn btn-primary" type="submit"><i data-lucide="link" width="16" height="16"></i> Einmal-Link erstellen</button><a class="btn btn-secondary" href="{{ route('otl.index') }}">Abbrechen</a></div>
</form>
@endsection
