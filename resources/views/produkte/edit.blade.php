@extends('layouts.app')

@section('title', __('catalog.edit_product'))

@section('content')
<div class="page-header">
    <a href="{{ route('produkte.show', $produkt) }}" class="btn btn-sm btn-ghost" style="margin-bottom:var(--space-3)"><i data-lucide="arrow-left" width="14" height="14"></i> Zurück zum Produkt</a>
    <div class="page-title">{{ $produkt->name }}</div>
    <div class="page-subtitle">{{ __('catalog.edit_product') }}</div>
</div>

<form method="POST" action="{{ route('produkte.update', $produkt) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('produkte._form', ['produkt' => $produkt, 'submitLabel' => __('catalog.save_changes')])
</form>

@foreach($produkt->images ?? [] as $index => $image)
    <form id="delete-product-image-{{ $index }}" method="POST" action="{{ route('produkte.images.destroy', [$produkt, $index]) }}" hidden>
        @csrf
        @method('DELETE')
    </form>
@endforeach
@endsection
