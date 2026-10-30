@extends('layouts.admin')

@section('title', 'Cronjobs - Admin')

@section('content')
<div class="page-header">
    <div class="page-title">Cronjobs</div>
    <div class="page-subtitle">Automatische Hintergrundaufgaben verwalten</div>
</div>

<div class="alert alert-warning" style="margin-bottom:var(--space-6)">
    <i data-lucide="triangle-alert" width="18" height="18" class="alert-icon"></i>
    <div><div class="alert-title">Server-Cronjob erforderlich</div><div class="alert-text">Der Laravel-Scheduler muss auf dem Server weiterhin jede Minute mit <code>php artisan schedule:run</code> gestartet werden.</div></div>
</div>

<form method="POST" action="{{ route('admin.cron-jobs.update') }}">
    @csrf
    @method('PUT')

    <div class="card">
        <div class="card-title"><i data-lucide="clock-3" width="16" height="16"></i> Geplante Aufgaben</div>
        <div style="overflow-x:auto">
        <table class="article-table">
            <thead>
                <tr>
                    <th>Aufgabe</th>
                    <th>Aktiv</th>
                    <th>Intervall</th>
                </tr>
            </thead>
            <tbody>
                @foreach($definitions as $job => $definition)
                    @php($setting = $settings->get($job))
                    <tr>
                        <td><b>{{ $definition['label'] }}</b><div class="field-hint">{{ $definition['description'] }}</div><code>{{ $definition['command'] }}</code></td>
                        <td><label style="display:inline-flex;align-items:center;gap:var(--space-2);cursor:pointer"><input type="checkbox" name="jobs[{{ $job }}][enabled]" value="1" @checked(old("jobs.$job.enabled", $setting?->enabled ?? true))> Ja</label></td>
                        <td><select class="inp" name="jobs[{{ $job }}][frequency]" style="min-width:180px">@foreach($frequencies as $value => $label)<option value="{{ $value }}" @selected(old("jobs.$job.frequency", $setting?->frequency ?? $definition['frequency']) === $value)>{{ $label }}</option>@endforeach</select></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>

    <div style="display:flex;justify-content:flex-end;margin-top:var(--space-5)">
        <button type="submit" class="btn btn-primary"><i data-lucide="save" width="16" height="16"></i> Einstellungen speichern</button>
    </div>
</form>
@endsection
