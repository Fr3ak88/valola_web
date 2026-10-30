@extends('layouts.app')

@section('title', 'Dokument hochladen')

@section('content')
<div class="page-header"><div class="page-title">Dokument hochladen</div><div class="page-subtitle">Dateien werden ausschließlich im isolierten Speicher dieses Mandanten abgelegt.</div></div>
@include('components.document-upload', ['documentable' => null, 'customerId' => null, 'customers' => $customers, 'categories' => $categories])
@endsection
