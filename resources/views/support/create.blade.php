@extends('layouts.app')

@section('title', 'Neues Ticket')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Neues Ticket</div>
        <div class="page-subtitle">Support-Anfrage erstellen</div>
    </div>
    <a href="{{ route('support.index') }}" class="btn btn-secondary">
        <i data-lucide="arrow-left" width="16" height="16"></i> Zur&uuml;ck
    </a>
</div>

<div class="card" style="max-width:48rem;margin:0 auto">
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-error">
                <i data-lucide="alert-circle" width="18" height="18" class="alert-icon"></i>
                <div>
                    <div class="alert-title">Bitte korrigieren Sie folgende Fehler:</div>
                    <ul class="list-disc list-inside mt-1 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('support.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>Betreff <span class="req">*</span></label>
                <input type="text" name="subject" class="inp" placeholder="Kurze Beschreibung des Problems" value="{{ old('subject') }}" required>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4);margin-bottom:var(--space-4)">
                <div class="field" style="margin-bottom:0">
                    <label>Kategorie <span class="req">*</span></label>
                    <select name="category" class="inp" required>
                        <option value="general" {{ old('category') === 'general' ? 'selected' : '' }}>Allgemein</option>
                        <option value="technical" {{ old('category') === 'technical' ? 'selected' : '' }}>Technisch</option>
                        <option value="billing" {{ old('category') === 'billing' ? 'selected' : '' }}>Abrechnung</option>
                        <option value="other" {{ old('category') === 'other' ? 'selected' : '' }}>Sonstiges</option>
                    </select>
                </div>
                <div class="field" style="margin-bottom:0">
                    <label>Priorit&auml;t</label>
                    <select name="priority" class="inp">
                        <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>Niedrig</option>
                        <option value="medium" {{ old('priority', 'medium') === 'medium' ? 'selected' : '' }}>Normal</option>
                        <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>Hoch</option>
                    </select>
                </div>
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>Nachricht <span class="req">*</span></label>
                <textarea name="message" class="inp" rows="6" placeholder="Beschreiben Sie Ihr Anliegen so detailliert wie m&ouml;glich..." required>{{ old('message') }}</textarea>
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>Anh&auml;nge</label>
                <input type="file" name="attachments[]" class="inp" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.gif,.txt,.csv,.zip">
                <div class="field-hint">Mehrere Dateien m&ouml;glich (max. 10MB pro Datei)</div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%">
                <i data-lucide="send" width="16" height="16"></i> Ticket erstellen
            </button>
        </form>
    </div>
</div>
@endsection
