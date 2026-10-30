@extends('layouts.public')

@section('title', __('shared.two_factor'))

@section('content')
<div class="card" style="max-width:28rem;margin:var(--space-8) auto;padding:var(--space-6);text-align:center">
    <h1 style="font-size:var(--text-xl);margin-bottom:var(--space-3)">{{ __('shared.security_code') }}</h1>
    <p style="color:var(--color-text-muted);margin-bottom:var(--space-5)">{{ __('shared.security_code_description') }}</p>
    @if ($hasPasskeys)
        <button class="btn btn-primary" type="button" data-passkey-verify
            data-options-url="{{ route('two-factor.passkey.options') }}"
            data-submit-url="{{ route('two-factor.passkey.verify') }}">
            {{ __('shared.confirm_with_biometrics') }}
        </button>
        <p data-passkey-status style="min-height:1.5rem;color:var(--color-text-muted);font-size:var(--text-sm);margin:var(--space-3) 0"></p>
        <p style="color:var(--color-text-muted);font-size:var(--text-sm);margin-bottom:var(--space-5)">{{ __('shared.or_use_authenticator') }}</p>
    @endif
    <form method="POST" action="{{ route('two-factor.challenge.verify') }}">
        @csrf
        <label for="code">{{ __('shared.authenticator_or_recovery_code') }}</label>
        <input id="code" name="code" inputmode="text" autocomplete="one-time-code" required autofocus style="display:block;width:100%;margin:var(--space-2) 0 var(--space-3);padding:var(--space-3);text-align:center;letter-spacing:.15em">
        @error('code')<p style="color:var(--color-error);font-size:var(--text-sm)">{{ $message }}</p>@enderror
        <button class="btn btn-primary" type="submit">{{ __('shared.confirm') }}</button>
    </form>
</div>
@endsection
