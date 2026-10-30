@extends('layouts.public')

@section('title', __('shared.two_factor'))

@section('content')
<div class="card" style="max-width:32rem;margin:var(--space-8) auto;padding:var(--space-6);text-align:center">
    <h1 style="font-size:var(--text-xl);margin-bottom:var(--space-3)">{{ __('shared.setup_two_factor') }}</h1>
    <p style="color:var(--color-text-muted);margin-bottom:var(--space-5)">{{ __('shared.setup_two_factor_description') }}</p>
    <img src="{{ $qrCode }}" width="240" height="240" alt="{{ __('shared.two_factor_qr_alt') }}">
    <p class="article-sku" style="margin:var(--space-4) 0">{{ __('shared.manual_key', ['secret' => $secret]) }}</p>

    <form method="POST" action="{{ route('two-factor.setup.confirm') }}">
        @csrf
        <label for="code">{{ __('shared.authenticator_code') }}</label>
        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus style="display:block;width:100%;margin:var(--space-2) 0 var(--space-3);padding:var(--space-3);text-align:center;letter-spacing:.2em" maxlength="6">
        @error('code')<p style="color:var(--color-error);font-size:var(--text-sm)">{{ $message }}</p>@enderror
        <button class="btn btn-primary" type="submit">{{ __('shared.confirm_setup') }}</button>
    </form>
</div>
@endsection
