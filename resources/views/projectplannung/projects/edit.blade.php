@extends('layouts.app')

@section('title', __('Edit project'))

@section('content')
<div class="page-header">
    <a href="{{ route('projectplannung.projects.index') }}" class="btn btn-sm btn-ghost" style="margin-bottom:var(--space-3)">
        <i data-lucide="arrow-left" width="14" height="14"></i> {{ __('Back') }}
    </a>
    <div class="page-title">{{ $project->name }}</div>
    <div class="page-subtitle">{{ __('Edit project data and planning status') }}</div>
</div>

<form method="POST" action="{{ route('projectplannung.projects.update', $project) }}" enctype="multipart/form-data" style="max-width:48rem">
    @csrf
    @method('PUT')
    <div class="card">
        @include('projectplannung.projects._form')
    </div>
    <div style="margin-top:var(--space-6);display:flex;gap:var(--space-3)">
        <button type="submit" class="btn btn-primary"><i data-lucide="save" width="16" height="16"></i> {{ __('Save changes') }}</button>
        <a href="{{ route('projectplannung.projects.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
    </div>
</form>
@endsection
