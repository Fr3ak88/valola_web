@extends('layouts.public')

@section('title', __('shared.recovery_codes'))

@section('content')
<div class="card" style="max-width:32rem;margin:var(--space-8) auto;padding:var(--space-6);text-align:center">
    <h1 style="font-size:var(--text-xl);margin-bottom:var(--space-3)">{{ __('shared.save_recovery_codes') }}</h1>
    <p style="color:var(--color-text-muted);margin-bottom:var(--space-5)">{{ __('shared.recovery_codes_description') }}</p>
    <div class="article-sku" style="display:grid;grid-template-columns:repeat(2,1fr);gap:var(--space-2);padding:var(--space-4);background:var(--color-surface-2);margin-bottom:var(--space-5)">
        @foreach($codes as $code)<span>{{ $code }}</span>@endforeach
    </div>
    <form method="POST" action="{{ route('two-factor.recovery-codes.acknowledge') }}">
        @csrf
        <button class="btn btn-primary" type="submit">{{ __('shared.codes_saved') }}</button>
    </form>
</div>
@endsection
