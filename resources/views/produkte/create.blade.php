@extends('layouts.app')

@section('title', __('catalog.new_product'))

@section('content')
<div class="page-header">
    <a href="{{ route('produkte.index') }}" class="btn btn-sm btn-ghost" style="margin-bottom:var(--space-3)"><i data-lucide="arrow-left" width="14" height="14"></i> {{ __('catalog.back') }}</a>
    <div class="page-title">{{ __('catalog.new_product') }}</div>
    <div class="page-subtitle">Lege neues Produkt an.</div>
</div>

<form method="POST" action="{{ route('produkte.store') }}" enctype="multipart/form-data">
    @csrf
    @include('produkte._form', ['produkt' => null, 'submitLabel' => __('catalog.save_product')])
</form>
@endsection
1
