@extends('layouts.app')

@section('title', 'Artikel bearbeiten')

@section('content')
<div class="page-header"><div class="page-title">Artikel bearbeiten</div><div class="page-subtitle">{{ $article->title }}</div></div>
@include('knowledge-base.form', ['action' => route('knowledge-base.update', $article), 'method' => 'PUT'])
@endsection
