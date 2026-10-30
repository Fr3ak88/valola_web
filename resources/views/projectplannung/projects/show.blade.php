@extends('layouts.app')

@section('title', $project->name)

@section('content')
<div class="page-header">
    <a href="{{ route('projectplannung.projects.index') }}" class="btn btn-sm btn-ghost" style="margin-bottom:var(--space-3)">
        <i data-lucide="arrow-left" width="14" height="14"></i> {{ __('Back') }}
    </a>
    <div class="page-title">{{ $project->name }}</div>
    <div class="page-subtitle">{{ __('Project overview and notes') }}</div>
    <div style="margin-left:auto">
        <a href="{{ route('projectplannung.projects.edit', $project->id) }}" class="btn btn-secondary">
            <i data-lucide="pencil" width="16" height="16"></i> {{ __('Edit') }}
        </a>
    </div>
</div>

<div class="card">
    <div class="card-title"><i data-lucide="folder-kanban" width="16" height="16"></i> {{ __('Project details') }}</div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:var(--space-4);margin-bottom:var(--space-5)">
        <div>
            <div style="font-size:var(--text-xs);color:var(--color-text-muted);margin-bottom:var(--space-1)">{{ __('Status') }}</div>
            <form method="POST" action="{{ route('projectplannung.projects.status.update', $project->id) }}" style="display:flex;gap:var(--space-2);align-items:center">
                @csrf
                @method('PATCH')
                <select name="status" class="inp" aria-label="{{ __('Status') }}" style="min-width:0;padding:var(--space-2)">
                    @foreach(\App\Models\Projectplannung\Project::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected($project->status === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-secondary">{{ __('Save') }}</button>
            </form>
            @error('status')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div>
            <div style="font-size:var(--text-xs);color:var(--color-text-muted);margin-bottom:var(--space-1)">{{ __('Due date') }}</div>
            <div style="font-weight:500">{{ $project->due_date?->format('d.m.Y') ?? __('No deadline') }}</div>
        </div>
        <div>
            <div style="font-size:var(--text-xs);color:var(--color-text-muted);margin-bottom:var(--space-1)">{{ __('Priority') }}</div>
            <div style="font-weight:500">{{ __(\App\Models\Projectplannung\Project::PRIORITIES[$project->priority]) }}</div>
        </div>
        <div>
            <div style="font-size:var(--text-xs);color:var(--color-text-muted);margin-bottom:var(--space-1)">{{ __('Created on') }}</div>
            <div style="font-weight:500">{{ $project->created_at->format('d.m.Y H:i') }}</div>
        </div>
    </div>
    @if($project->description)
        <div style="padding-top:var(--space-4);border-top:1px solid var(--color-border);white-space:pre-wrap;line-height:1.6">{{ $project->description }}</div>
    @endif
</div>

@if($project->images || $project->files)
<div class="card" style="margin-top:var(--space-6)">
    <div class="card-title"><i data-lucide="paperclip" width="16" height="16"></i> Bilder und Anhänge</div>
    @if($project->images)
        <div style="display:flex;flex-wrap:wrap;gap:var(--space-3)">
            @foreach($project->images as $image)
                @php($imageUrl = route('projectplannung.projects.images.show', [$project->id, $loop->index]))
                <button type="button" class="project-image-preview" data-project-image="{{ $imageUrl }}" aria-label="Projektbild vergrößern" style="width:5rem;height:5rem;padding:0;border:1px solid var(--color-border);border-radius:var(--radius-md);overflow:hidden;background:var(--color-surface);cursor:zoom-in">
                    <img src="{{ $imageUrl }}" alt="Projektbild von {{ $project->name }}" style="display:block;width:5rem;height:5rem;object-fit:cover">
                </button>
            @endforeach
        </div>
    @endif
    @if($project->files)
        <div style="display:flex;flex-direction:column;gap:var(--space-2);{{ $project->images ? 'margin-top:var(--space-5)' : '' }}">
            @foreach($project->files as $file)
                <a href="{{ route('projectplannung.projects.files.show', [$project->id, $loop->index]) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm" style="width:max-content;max-width:100%"><i data-lucide="file" width="14" height="14"></i>{{ $file['name'] }}</a>
            @endforeach
        </div>
    @endif
</div>
@endif

@if(auth()->user()->hasModule('time_tracking'))
<div class="card" style="margin-top:var(--space-6)">
    <div class="card-title"><i data-lucide="clock-3" width="16" height="16"></i> Zeit erfassen</div>
    <div style="margin-bottom:var(--space-4);font-size:var(--text-sm);color:var(--color-text-muted)">Bisher erfasst: <strong style="color:var(--color-text)">{{ intdiv($trackedMinutes, 60) }}:{{ str_pad((string) ($trackedMinutes % 60), 2, '0', STR_PAD_LEFT) }} Std.</strong></div>
    <form method="POST" action="{{ route('zeiterfassung.store') }}">
        @csrf
        <input type="hidden" name="project_id" value="{{ $project->id }}">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:var(--space-4)">
            <div class="field"><label for="time_entry_date">Datum</label><input type="date" id="time_entry_date" name="entry_date" class="inp" value="{{ old('entry_date', now()->format('Y-m-d')) }}" required></div>
            <div class="field"><label for="time_entry_minutes">Dauer in Minuten</label><input type="number" id="time_entry_minutes" name="minutes" class="inp" min="1" max="1440" value="{{ old('minutes') }}" required></div>
        </div>
        <div class="field"><label for="time_entry_description">Beschreibung</label><textarea id="time_entry_description" name="description" class="inp" rows="2" placeholder="Woran hast du gearbeitet?">{{ old('description') }}</textarea></div>
        @if($errors->any())<div class="field-error" style="margin-bottom:var(--space-4)">{{ $errors->first() }}</div>@endif
        <button type="submit" class="btn btn-primary"><i data-lucide="save" width="16" height="16"></i> Zeit speichern</button>
    </form>
    @if($timeEntries->isNotEmpty())
        <div style="margin-top:var(--space-5);padding-top:var(--space-4);border-top:1px solid var(--color-border)">
            @foreach($timeEntries as $entry)
                <div style="display:flex;justify-content:space-between;gap:var(--space-4);padding:var(--space-2) 0;{{ !$loop->last ? 'border-bottom:1px solid var(--color-border)' : '' }}"><span>{{ $entry->entry_date->format('d.m.Y') }} · {{ $entry->author_name }}@if($entry->description) · {{ $entry->description }}@endif</span><strong>{{ intdiv($entry->minutes, 60) }}:{{ str_pad((string) ($entry->minutes % 60), 2, '0', STR_PAD_LEFT) }} Std.</strong></div>
            @endforeach
        </div>
    @endif
</div>
@endif

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-title"><i data-lucide="notebook-pen" width="16" height="16"></i> Neue Notiz</div>
    <form method="POST" action="{{ route('projectplannung.projects.notes.store', $project->id) }}">
        @csrf
        <div class="field">
            <label for="content">Notiz</label>
            <textarea id="content" name="content" class="inp" rows="4" placeholder="Fortschritt, Entscheidungen oder nächste Schritte festhalten..." required>{{ old('content') }}</textarea>
            @error('content')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary"><i data-lucide="plus" width="16" height="16"></i> Notiz hinzufügen</button>
    </form>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-title"><i data-lucide="history" width="16" height="16"></i> Notizen</div>
    @forelse($notes as $note)
        <article style="padding:var(--space-4) 0;{{ !$loop->last ? 'border-bottom:1px solid var(--color-border)' : '' }}">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:var(--space-4);margin-bottom:var(--space-2)">
                <div style="font-size:var(--text-sm);font-weight:600">{{ $note->author_name }}</div>
                <div style="display:flex;align-items:center;gap:var(--space-3);color:var(--color-text-muted);font-size:var(--text-xs)">
                    <span>{{ $note->created_at->format('d.m.Y H:i') }}</span>
                    <form method="POST" action="{{ route('projectplannung.projects.notes.destroy', [$project->id, $note->id]) }}" onsubmit="return confirm('Notiz wirklich löschen?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-ghost">Löschen</button>
                    </form>
                </div>
            </div>
            <div style="white-space:pre-wrap;line-height:1.6">{{ $note->content }}</div>
        </article>
    @empty
        <div style="text-align:center;padding:var(--space-8) 0;color:var(--color-text-faint)">Noch keine Notizen vorhanden.</div>
    @endforelse
</div>
<div id="project-image-overlay" hidden style="position:fixed;inset:0;z-index:200;place-items:center;padding:var(--space-6);background:rgba(0,0,0,.75)" role="dialog" aria-modal="true" aria-label="Projektbild vergrößert">
    <div style="position:relative;max-width:min(90vw,72rem);max-height:90vh">
        <button type="button" id="project-image-overlay-close" class="btn btn-secondary btn-sm" style="position:absolute;top:var(--space-3);right:var(--space-3);z-index:1"><i data-lucide="x" width="16" height="16"></i> Schließen</button>
        <img id="project-image-overlay-image" src="" alt="" style="display:block;max-width:90vw;max-height:90vh;border-radius:var(--radius-lg);box-shadow:var(--shadow-lg)">
    </div>
</div>

@endsection

@push('scripts')
<script>
(() => {
    const overlay = document.getElementById('project-image-overlay');
    const image = document.getElementById('project-image-overlay-image');
    const close = () => {
        overlay.hidden = true;
        overlay.style.display = '';
        image.src = '';
    };

    document.querySelectorAll('[data-project-image]').forEach(button => button.addEventListener('click', () => {
        image.src = button.dataset.projectImage;
        image.alt = button.querySelector('img').alt;
        overlay.hidden = false;
        overlay.style.display = 'grid';
    }));
    document.getElementById('project-image-overlay-close').addEventListener('click', close);
    overlay.addEventListener('click', event => {
        if (event.target === overlay) close();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !overlay.hidden) close();
    });
})();
</script>
@endpush
