@extends('layouts.admin')

@section('title', 'Backups — Admin')

@section('content')
<div class="page-header">
    <div class="page-title">Backups</div>
    <div class="page-subtitle">Datenbank-Backups des Gesamtsystems und einzelner Firmen</div>
</div>

<div class="card" style="margin-bottom:var(--space-6)">
    <div class="card-title"><i data-lucide="database-backup" width="16" height="16"></i> Gesamtsystem</div>
    <p style="color:var(--color-text-muted);margin:var(--space-3) 0 var(--space-5)">
        Erstellt ein ZIP-Archiv mit der zentralen Datenbank und allen {{ $tenants->count() }} Tenant-Datenbanken.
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

<div class="card">
    <div class="card-title"><i data-lucide="building-2" width="16" height="16"></i> Firmen einzeln sichern</div>
    <div class="table-wrap" style="margin-top:var(--space-4)">
        <table class="article-table">
            <thead><tr><th>Firma</th><th>Datenbank</th><th style="width:1%"></th></tr></thead>
            <tbody>
                @forelse($tenants as $tenant)
                    <tr>
                        <td>{{ $tenant->company }}</td>
                        <td style="font-family:var(--font-mono)">{{ $tenant->database_name ?: \Illuminate\Support\Str::slug($tenant->company) }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.backups.tenant', $tenant) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-secondary"><i data-lucide="download" width="14" height="14"></i> Backup</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="color:var(--color-text-muted)">Keine Firmen vorhanden.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
