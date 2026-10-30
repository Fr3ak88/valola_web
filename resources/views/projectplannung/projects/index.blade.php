@extends('layouts.app')

@section('title', __('Project planning'))

@section('content')
<div class="page-header">
    <div class="page-title">{{ __('Project planning') }}</div>
    <div class="page-subtitle">{{ __('Plan projects and track their progress') }}</div>
    <div style="margin-left:auto">
        <a href="{{ route('projectplannung.projects.create') }}" class="btn btn-primary">
            <i data-lucide="plus" width="16" height="16"></i> {{ __('New project') }}
        </a>
    </div>
</div>

<div class="card">
    <div class="card-title"><i data-lucide="folder-kanban" width="16" height="16"></i> {{ __('Projects') }}</div>
    <nav class="project-tabs" aria-label="Projektstatus">
        <a href="{{ route('projectplannung.projects.index', ['tab' => 'current']) }}" class="project-tab {{ $tab === 'current' ? 'active' : '' }}">Aktuell</a>
        <a href="{{ route('projectplannung.projects.index', ['tab' => 'archive']) }}" class="project-tab {{ $tab === 'archive' ? 'active' : '' }}">Archiv</a>
    </nav>

    @if($projects->isEmpty())
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
            {{ $tab === 'archive' ? 'Keine abgeschlossenen Projekte im Archiv.' : __('No projects yet.') }}
            @if($tab === 'current')
                <br><a href="{{ route('projectplannung.projects.create') }}" style="color:var(--color-primary);text-decoration:none">{{ __('Create your first project') }}</a>
            @endif
        </div>
    @else
        @php
            $sortUrl = function (string $field) use ($tab, $sort, $direction) {
                return route('projectplannung.projects.index', [
                    'tab' => $tab,
                    'sort' => $field,
                    'direction' => $sort === $field && $direction === 'asc' ? 'desc' : 'asc',
                ]);
            };
            $sortIndicator = fn (string $field) => $sort === $field ? ($direction === 'asc' ? ' ▲' : ' ▼') : '';
        @endphp
        <table class="article-table">
            <thead>
                <tr>
                    <th><a href="{{ $sortUrl('name') }}" style="color:inherit;text-decoration:none">{{ __('Project') }}{{ $sortIndicator('name') }}</a></th>
                    <th><a href="{{ $sortUrl('status') }}" style="color:inherit;text-decoration:none">{{ __('Status') }}{{ $sortIndicator('status') }}</a></th>
                    <th><a href="{{ $sortUrl('priority') }}" style="color:inherit;text-decoration:none">{{ __('Priority') }}{{ $sortIndicator('priority') }}</a></th>
                    <th><a href="{{ $sortUrl('due_date') }}" style="color:inherit;text-decoration:none">{{ __('Due date') }}{{ $sortIndicator('due_date') }}</a></th>
                    <th style="text-align:right">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($projects as $project)
                    <tr>
                        <td>
                            <a href="{{ route('projectplannung.projects.show', $project->id) }}" style="color:var(--color-text);text-decoration:none"><b>{{ $project->name }}</b></a>
                            @if($project->description)<br><span class="article-sku">{{ \Illuminate\Support\Str::limit($project->description, 100) }}</span>@endif
                        </td>
                        <td>{{ __(\App\Models\Projectplannung\Project::STATUSES[$project->status]) }}</td>
                        <td>{{ __(\App\Models\Projectplannung\Project::PRIORITIES[$project->priority]) }}</td>
                        <td>{{ $project->due_date?->format('d.m.Y') ?? __('No deadline') }}</td>
                        <td style="text-align:right">
                            <div style="display:flex;justify-content:flex-end;gap:var(--space-2)">
                                <a href="{{ route('projectplannung.projects.show', $project->id) }}" class="btn btn-sm btn-ghost">{{ __('Details') }}</a>
                                <a href="{{ route('projectplannung.projects.edit', $project) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('projectplannung.projects.destroy', $project) }}" onsubmit="return confirm('{{ __('Really delete this project?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-ghost">{{ __('Delete') }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div style="margin-top:var(--space-4)">{{ $projects->links() }}</div>
    @endif
</div>
@endsection
