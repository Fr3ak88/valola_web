@extends('layouts.customer')

@section('title', 'Wissensdatenbank')

@section('content')
<div class="page-header"><div class="page-title">Wissensdatenbank</div><div class="page-subtitle">Antworten und Anleitungen für häufige Fragen.</div></div>
<div class="card" style="max-width:52rem;margin:0 auto">
    <form method="GET" style="display:flex;gap:var(--space-3);margin-bottom:var(--space-5)">
        <input class="inp" type="search" name="search" value="{{ $search }}" placeholder="Wissensdatenbank durchsuchen" aria-label="Wissensdatenbank durchsuchen">
        <button class="btn btn-primary" type="submit">Suchen</button>
    </form>
    @forelse($articles as $article)
        <article class="kb-list-item">
            <div><a class="kb-title" href="{{ route('customer.knowledge-base.show', $article->slug) }}">{{ $article->title }}</a><p class="kb-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($article->content), 180) }}</p></div>
            <i data-lucide="chevron-right" width="18" height="18" style="color:var(--color-text-faint)"></i>
        </article>
    @empty
        <div class="kb-empty">Zu Ihrer Suche wurden keine Artikel gefunden.</div>
    @endforelse
    <div style="margin-top:var(--space-5)">{{ $articles->links() }}</div>
</div>
@endsection
