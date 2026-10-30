<div class="field">
    <label for="name">{{ __('Project name') }}</label>
    <input type="text" id="name" name="name" class="inp" value="{{ old('name', $project->name ?? '') }}" required autofocus>
    @error('name')<div class="field-error">{{ $message }}</div>@enderror
</div>

<div class="field">
    <label for="description">{{ __('Description') }}</label>
    <textarea id="description" name="description" class="inp" rows="5">{{ old('description', $project->description ?? '') }}</textarea>
    @error('description')<div class="field-error">{{ $message }}</div>@enderror
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:var(--space-4)">
    <div class="field">
        <label for="status">{{ __('Status') }}</label>
        <select id="status" name="status" class="inp" required>
            @foreach($statuses as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $project->status ?? 'planned') === $value)>{{ __($label) }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="due_date">{{ __('Due date') }}</label>
        <input type="date" id="due_date" name="due_date" class="inp" value="{{ old('due_date', isset($project) && $project->due_date ? $project->due_date->format('Y-m-d') : '') }}">
    </div>
    <div class="field">
        <label for="priority">{{ __('Priority') }}</label>
        <select id="priority" name="priority" class="inp" required>
            @foreach(\App\Models\Projectplannung\Project::PRIORITIES as $value => $label)
                <option value="{{ $value }}" @selected(old('priority', $project->priority ?? 'medium') === $value)>{{ __($label) }}</option>
            @endforeach
        </select>
    </div>
</div>
@error('status')<div class="field-error">{{ $message }}</div>@enderror
@error('due_date')<div class="field-error">{{ $message }}</div>@enderror
@error('priority')<div class="field-error">{{ $message }}</div>@enderror

<div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4);margin-top:var(--space-4)">
    <div class="field">
        <label for="images">{{ __('Images') }}</label>
        <input type="file" id="images" name="images[]" class="inp" accept="image/*" multiple>
        <div class="field-hint">{{ __('Up to 10 images, maximum 5 MB each.') }}</div>
        @error('images')<div class="field-error">{{ $message }}</div>@enderror
        @error('images.*')<div class="field-error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="files">{{ __('File attachments') }}</label>
        <input type="file" id="files" name="files[]" class="inp" multiple>
        <div class="field-hint">{{ __('For example documents, plans, or archives. Up to 10 files, maximum 50 MB each.') }}</div>
        @error('files')<div class="field-error">{{ $message }}</div>@enderror
        @error('files.*')<div class="field-error">{{ $message }}</div>@enderror
    </div>
</div>
