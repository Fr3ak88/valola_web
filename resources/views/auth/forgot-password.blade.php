@extends('layouts.public')

@section('title', __('shared.forgot_password'))

@section('content')
<div class="card" style="max-width:28rem;margin:var(--space-8) auto;padding:var(--space-6)">
    <h1 style="font-size:var(--text-xl);margin-bottom:var(--space-3)">{{ __('shared.forgot_password') }}</h1>
    <p style="color:var(--color-text-muted);margin-bottom:var(--space-5)">{{ __('shared.reset_password_description') }}</p>
    @if(session('status'))<p style="color:var(--color-success);margin-bottom:var(--space-3)">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">{{ __('shared.email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" style="display:block;width:100%;margin:var(--space-2) 0 var(--space-3);padding:var(--space-3)">
        @error('email')<p style="color:var(--color-error);font-size:var(--text-sm)">{{ $message }}</p>@enderror
        <button class="btn btn-primary" type="submit">{{ __('shared.send_reset_link') }}</button>
    </form>
</div>
@endsection
