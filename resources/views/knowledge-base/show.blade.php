@extends('layouts.app')

@section('title', $article->title)

@section('content')
<div class="page-header">
    <a href="{{ route('knowledge-base.index') }}" class="btn btn-sm btn-ghost" style="margin-bottom:var(--space-3)"><i data-lucide="arrow-left" width="14" height="14"></i> Zurück</a>
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:var(--space-4);flex-wrap:wrap"><div><div class="page-title">{{ $article->title }}</div><div class="page-subtitle">{{ $article->is_public ? 'Öffentlicher Artikel' : 'Interner Leitfaden' }} · {{ $article->is_published ? 'Veröffentlicht' : 'Entwurf' }}@if($article->product) · {{ $article->product->name }}@endif</div></div>@if(auth()->user()->canManageUsers())<a class="btn btn-secondary" href="{{ route('knowledge-base.edit', $article) }}"><i data-lucide="pencil" width="16" height="16"></i> Bearbeiten</a>@endif</div>
</div>
<article class="card kb-content">{!! nl2br(e($article->content)) !!}</article>
@if(auth()->user()->canManageUsers())<form method="POST" action="{{ route('knowledge-base.destroy', $article) }}" onsubmit="return confirm('Artikel wirklich löschen?')">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">Artikel löschen</button></form>@endif
@endsection
