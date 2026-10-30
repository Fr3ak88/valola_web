@extends('layouts.app')

@section('title', __('catalog.products'))

@section('content')
<div class="page-header">
    <div class="page-title">{{ __('catalog.products') }}</div>
    <div class="page-subtitle">Artikelverwaltung</div>
    <div style="margin-left:auto">
        <a href="{{ route('produkte.create') }}" class="btn btn-primary">
            <i data-lucide="plus" width="16" height="16"></i> {{ __('catalog.new_product') }}
        </a>
    </div>
</div>

<div class="card">
    <div class="card-title"><i data-lucide="package" width="16" height="16"></i> Alle Produkte</div>

    <form method="GET" action="{{ route('produkte.index') }}" style="margin-bottom:var(--space-4)">
        <div style="display:flex;gap:var(--space-3)">
            <input type="text" name="search" class="inp" placeholder="Suche nach Artikelnummer, Name oder EAN…" value="{{ $search }}" style="flex:1">
            <button type="submit" class="btn btn-secondary">
            <i data-lucide="search" width="16" height="16"></i> {{ __('catalog.search') }}
            </button>
            @if($search)
                <a href="{{ route('produkte.index') }}" class="btn btn-ghost">{{ __('catalog.reset') }}</a>
            @endif
        </div>
    </form>

    @if($produkte->isEmpty())
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
            {{ __('catalog.no_products') }}<br>
            <a href="{{ route('produkte.create') }}" style="color:var(--color-primary);text-decoration:none">{{ __('catalog.create_first') }} →</a>
        </div>
    @else
        <div class="overview-header">
            <div class="overview-row">
                <span>Artikelnr.</span>
                <span>Name</span>
                <span>EAN</span>
                <span>Preis</span>
                <span>Einheit</span>
                <span>Status</span>
            </div>
        </div>

        @foreach($produkte as $produkt)
            <div class="overview-row">
                <span>
                    <a href="{{ route('produkte.show', $produkt) }}" style="color:var(--color-text);text-decoration:none">
                        <b>{{ $produkt->artikelnummer }}</b>
                    </a>
                </span>
                <span>{{ $produkt->name }}</span>
                <span style="font-family:var(--font-mono);font-size:var(--text-sm)">{{ $produkt->ean ?? '—' }}</span>
                <span style="font-family:var(--font-mono)">{{ number_format($produkt->einzelpreis, 2, ',', '.') }} €</span>
                <span>{{ $produkt->einheit }}</span>
                <span>
                    <span class="status-badge {{ $produkt->isActive() ? 'status-ok' : 'status-pending' }}">
                        {{ $produkt->isActive() ? __('catalog.active') : __('catalog.inactive') }}
                    </span>
                </span>
            </div>
        @endforeach

        <div style="margin-top:var(--space-4)">
            {{ $produkte->links() }}
        </div>
    @endif
</div>
@endsection
