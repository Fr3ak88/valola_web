@extends('layouts.customer')
@section('title', 'Annahme bestätigt')
@section('content')<div class="page-header"><div class="page-title">Annahme bestätigt</div></div><div class="alert alert-success"><div class="alert-text">Das Angebot {{ $angebot->angebotsnummer }} wurde verbindlich angenommen. Ein Auftrag wurde erstellt.</div></div>@endsection
