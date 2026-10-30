@extends('layouts.customer')

@section('title', $article->title)

@section('content')
<div style="max-width:52rem;margin:0 auto">
    <div class="page-header"><a href="{{ route('customer.knowledge-base.index') }}" class="btn btn-sm btn-ghost" style="margin-bottom:var(--space-3)"><i data-lucide="arrow-left" width="14" height="14"></i> Wissensdatenbank</a><div class="page-title">{{ $article->title }}</div></div>
    <article class="card kb-content">{!! nl2br(e($article->content)) !!}</article>
    <div class="kb-helpful"><span>Hat dieser Artikel geholfen?</span><a href="{{ route('customer.support.create') }}" class="btn btn-secondary btn-sm">Support-Ticket erstellen</a></div>
</div>
@endsection
