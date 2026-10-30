@extends('layouts.public')

@section('title', __('shared.reset_password'))

@section('content')
<div class="card" style="max-width:28rem;margin:var(--space-8) auto;padding:var(--space-6)">
    <h1 style="font-size:var(--text-xl);margin-bottom:var(--space-5)">{{ __('shared.set_new_password') }}</h1>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">{{ __('shared.email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" style="display:block;width:100%;margin:var(--space-2) 0 var(--space-3);padding:var(--space-3)">
        <label for="password">{{ __('shared.new_password') }}</label>
        <input id="password" type="password" name="password" required autocomplete="new-password" style="display:block;width:100%;margin:var(--space-2) 0 var(--space-3);padding:var(--space-3)">
        <label for="password_confirmation">{{ __('shared.repeat_password') }}</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" style="display:block;width:100%;margin:var(--space-2) 0 var(--space-3);padding:var(--space-3)">
        @if($errors->any())<p style="color:var(--color-error);font-size:var(--text-sm);margin-bottom:var(--space-3)">{{ $errors->first() }}</p>@endif
        <button class="btn btn-primary" type="submit">{{ __('shared.reset_password') }}</button>
    </form>
</div>
@endsection
