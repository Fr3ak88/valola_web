@extends('layouts.app')

@section('title', 'Wissensdatenbank')

@section('content')
<div class="page-header">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:var(--space-4);flex-wrap:wrap">
        <div><div class="page-title">Wissensdatenbank</div><div class="page-subtitle">Interne Leitfäden und öffentliche Hilfeartikel verwalten.</div></div>
        @if(auth()->user()->canManageUsers())<a href="{{ route('knowledge-base.create') }}" class="btn btn-primary"><i data-lucide="plus" width="16" height="16"></i> Artikel erstellen</a>@endif
    </div>
</div>

<div class="card">
    <form method="GET" style="display:flex;gap:var(--space-3);margin-bottom:var(--space-5)">
        <input class="inp" type="search" name="search" value="{{ $search }}" placeholder="Artikel durchsuchen" aria-label="Artikel durchsuchen">
        <button class="btn btn-secondary" type="submit">Suchen</button>
    </form>
    @forelse($articles as $article)
        <article class="kb-list-item">
            <div>
                <a class="kb-title" href="{{ route('knowledge-base.show', $article) }}">{{ $article->title }}</a>
                <p class="kb-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($article->content), 180) }}</p>
                <div class="kb-meta">{{ $article->is_public ? 'Öffentlich' : 'Intern' }} · {{ $article->is_published ? 'Veröffentlicht' : 'Entwurf' }}@if($article->product) · {{ $article->product->name }}@endif</div>
            </div>
            <span class="status-badge {{ $article->is_published ? 'status-ok' : 'status-pending' }}">{{ $article->is_published ? 'Veröffentlicht' : 'Entwurf' }}</span>
        </article>
    @empty
        <div class="kb-empty">Noch keine Artikel vorhanden.</div>
    @endforelse
    <div style="margin-top:var(--space-5)">{{ $articles->links() }}</div>
</div>
@endsection
