@extends('layouts.admin')

@section('title', 'Backups — Admin')

@section('content')
<div class="page-header">
    <div class="page-title">Backups</div>
    <div class="page-subtitle">Backup der Installationsdatenbank und des Quellcodes</div>
</div>

<div class="card" style="margin-bottom:var(--space-6)">
    <div class="card-title"><i data-lucide="database-backup" width="16" height="16"></i> Gesamtsystem</div>
    <p style="color:var(--color-text-muted);margin:var(--space-3) 0 var(--space-5)">
        Erstellt ein ZIP-Archiv der einzigen Installationsdatenbank.
    </p>
    <form method="POST" action="{{ route('admin.backups.system') }}">
        @csrf
        <button type="submit" class="btn btn-primary">
            <i data-lucide="download" width="16" height="16"></i> System-Backup erstellen
        </button>
    </form>
</div>

<div class="card" style="margin-bottom:var(--space-6)">
    <div class="card-title"><i data-lucide="file-archive" width="16" height="16"></i> Quellcode</div>
    <p style="color:var(--color-text-muted);margin:var(--space-3) 0 var(--space-5)">
        Erstellt ein ZIP-Archiv des Projektquellcodes. Abhängigkeiten, Laufzeitdaten, Build-Artefakte und .env-Dateien sind ausgeschlossen.
    </p>
    <form method="POST" action="{{ route('admin.backups.code') }}">
        @csrf
        <button type="submit" class="btn btn-secondary">
            <i data-lucide="download" width="16" height="16"></i> Code-Backup erstellen
        </button>
    </form>
</div>

@endsection
