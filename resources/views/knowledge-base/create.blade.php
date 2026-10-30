@extends('layouts.app')

@section('title', 'Artikel erstellen')

@section('content')
<div class="page-header"><div class="page-title">Artikel erstellen</div><div class="page-subtitle">Erstellen Sie einen internen Leitfaden oder einen Hilfeartikel für Kunden.</div></div>
@include('knowledge-base.form', ['action' => route('knowledge-base.store'), 'method' => 'POST'])
@endsection
