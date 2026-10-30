@extends('layouts.app')

@section('title', 'Module verwalten')

@section('content')
<div class="page-header">
    <div class="page-title">Module verwalten</div>
    <div class="page-subtitle">Wähle ein Modul aus, um Details anzuzeigen und es für dein Team zu aktivieren oder zu deaktivieren.</div>
</div>

@if ($errors->any())
    <div class="alert alert-error" style="margin-bottom:var(--space-5)">{{ $errors->first() }}</div>
@endif

<div class="card module-apps-card">
    <div class="card-body">
        <form id="module-form" method="POST" action="{{ route('firmenadmin.modules.update') }}">
            @csrf
            @method('PUT')
            <div class="module-app-grid">
                @foreach($modules as $key => $module)
                    @php($active = in_array($key, old('modules', $tenant->modules ?? []), true))
                    <input class="module-input" type="checkbox" name="modules[]" value="{{ $key }}" {{ $active ? 'checked' : '' }}>
                    <button type="button" class="module-app {{ $active ? 'is-active' : '' }}" data-module-key="{{ $key }}" data-module-label="{{ $module['label'] }}" data-module-icon="{{ $module['icon'] }}" data-module-description="{{ $module['description'] }}" data-module-active="{{ $active ? 'true' : 'false' }}" onclick="openModule(this)">
                        <span class="module-app-icon"><i data-lucide="{{ $module['icon'] }}" width="38" height="38"></i></span>
                        <span>{{ $module['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </form>
    </div>
</div>

<div id="module-overlay" class="module-overlay" hidden onclick="if (event.target === this) closeModule()">
    <div class="module-dialog" role="dialog" aria-modal="true" aria-labelledby="module-dialog-title">
        <button type="button" class="module-dialog-close" onclick="closeModule()" aria-label="Schließen"><i data-lucide="x" width="20" height="20"></i></button>
        <div id="module-dialog-icon" class="module-dialog-icon"></div>
        <h2 id="module-dialog-title"></h2>
        <p id="module-dialog-description"></p>
        <button id="module-dialog-action" type="button" class="btn"></button>
    </div>
</div>

<script>
var selectedModule;

function openModule(module) {
    selectedModule = module;
    var active = module.dataset.moduleActive === 'true';
    document.getElementById('module-dialog-title').textContent = module.dataset.moduleLabel;
    document.getElementById('module-dialog-description').textContent = module.dataset.moduleDescription;
    document.getElementById('module-dialog-icon').innerHTML = '<i data-lucide="' + module.dataset.moduleIcon + '" width="32" height="32"></i>';
    var action = document.getElementById('module-dialog-action');
    action.textContent = active ? 'Modul deaktivieren' : 'Modul aktivieren';
    action.className = active ? 'btn btn-danger' : 'btn btn-primary';
    document.getElementById('module-overlay').hidden = false;
    lucide.createIcons();
}

function closeModule() {
    document.getElementById('module-overlay').hidden = true;
    selectedModule = null;
}

document.getElementById('module-dialog-action').addEventListener('click', function () {
    var input = document.querySelector('.module-input[value="' + selectedModule.dataset.moduleKey + '"]');
    input.checked = selectedModule.dataset.moduleActive !== 'true';
    document.getElementById('module-form').submit();
});
</script>
@endsection
