@extends('layouts.app')

@section('title', 'Dokumente')

@section('content')
<div class="page-header">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:var(--space-4);flex-wrap:wrap">
        <div>
            <div class="page-title">Dokumente</div>
            <div class="page-subtitle">Sicher und getrennt je Mandant gespeichert.</div>
        </div>
        <a href="{{ route('documents.create') }}" class="btn btn-primary"><i data-lucide="upload" width="16" height="16"></i> Dokument hochladen</a>
    </div>
</div>
<div class="card">
    @if(session('share_url'))
        <div class="document-share-result">
            <strong>Einmal-Link erstellt</strong>
            <input class="inp" value="{{ session('share_url') }}" readonly onclick="this.select()">
            <div class="field-hint">Der Link kann genau einmal bis zum gewählten Zeitpunkt heruntergeladen werden.</div>
        </div>
    @endif

    <form method="GET" class="document-filter">
        <select class="inp" name="customer_id">
            <option value="">Alle Kunden</option>
            @foreach($customers as $customer)
                <option value="{{ $customer->id }}" @selected(($data['customer_id'] ?? null) == $customer->id)>{{ $customer->company ?: $customer->name }}</option>
            @endforeach
        </select>
        <select class="inp" name="category">
            <option value="">Alle Kategorien</option>
            @foreach(\App\Models\Document\Document::CATEGORIES as $value => $label)
                <option value="{{ $value }}" @selected(($data['category'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-secondary">Filtern</button>
    </form>

    @forelse($documents as $document)
        <div class="document-row">
            <div class="document-icon"><i data-lucide="{{ str_contains($document->mime_type, 'pdf') ? 'file-text' : 'file' }}" width="20" height="20"></i></div>
            <div class="document-details">
                <a href="{{ route('documents.download', $document) }}">{{ $document->original_name }}</a>
                <span>
                    {{ \App\Models\Document\Document::CATEGORIES[$document->category] }} · {{ number_format($document->file_size / 1024, 1, ',', '.') }} KB
                    @if($document->customer)
                        · {{ $document->customer->company ?: $document->customer->name }}
                    @endif
                </span>
            </div>
            <a class="btn btn-sm btn-secondary" href="{{ route('documents.download', $document) }}"><i data-lucide="download" width="14" height="14"></i> Download</a>
            <form method="POST" action="{{ route('documents.share.create', $document) }}">
                @csrf
                <input type="hidden" name="expires_at" value="{{ now()->addDay()->format('Y-m-d\TH:i') }}">
                <button class="btn btn-sm btn-ghost" type="submit">Einmal-Link</button>
            </form>
            @if(auth()->user()->canManageUsers())
                <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('Dokument wirklich löschen?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-ghost" type="submit">Löschen</button>
                </form>
            @endif
        </div>
    @empty
        <div class="kb-empty">Noch keine Dokumente vorhanden.</div>
    @endforelse
    <div style="margin-top:var(--space-5)">{{ $documents->links() }}</div>
</div>
@endsection
