@extends('layouts.admin')

@section('title', __('shared.edit_user_data') . ' — Admin')

@section('content')
<div class="page-header">
    <div class="page-title">{{ $user->name }} {{ __('shared.edit_user') }}</div>
    <div class="page-subtitle">{{ __('shared.edit_user_data') }}</div>
</div>

<div style="max-width:40rem">
    <div class="card">
        <form method="POST" action="{{ route('admin.users.update', $user) }}">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="login-error" style="margin-bottom:var(--space-5)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="field">
                <label for="name">Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" class="inp" value="{{ old('name', $user->name) }}" required>
            </div>

            <div class="field">
                <label for="email">E-Mail <span class="req">*</span></label>
                <input type="email" id="email" name="email" class="inp" value="{{ old('email', $user->email) }}" required>
            </div>

            <div class="field">
                <label for="password">{{ __('shared.new_password') }} <span style="color:var(--color-text-faint)">{{ __('shared.new_password_hint') }}</span></label>
                <input type="password" id="password" name="password" class="inp" placeholder="{{ __('shared.min_8_chars') }}" autocomplete="new-password">
            </div>

            <div class="field">
                <label for="password_confirmation">{{ __('shared.confirm_password') }}</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="inp" placeholder="{{ __('shared.repeat_password') }}" autocomplete="new-password">
            </div>

            <div class="field">
                <label for="role">{{ __('shared.role_label') }} <span class="req">*</span></label>
                <select id="role" name="role" class="inp" required>
                    <option value="user" {{ old('role', $user->role) === 'user' ? 'selected' : '' }}>{{ __('shared.user_role') }}</option>
                    <option value="firmenadmin" {{ old('role', $user->role) === 'firmenadmin' ? 'selected' : '' }}>{{ __('shared.firmen_admin_role') }}</option>
                    <option value="superadmin" {{ old('role', $user->role) === 'superadmin' ? 'selected' : '' }}>{{ __('shared.superadmin_role') }}</option>
                </select>
            </div>

            <div class="field">
                <label for="tenant_id">{{ __('shared.company_name_label') }}</label>
                <select id="tenant_id" name="tenant_id" class="inp">
                    <option value="">{{ __('shared.no_company_assigned') }}</option>
                    @foreach($tenants as $tenant)
                        <option value="{{ $tenant->id }}" @selected((string) old('tenant_id', $user->tenant_id) === (string) $tenant->id)>{{ $tenant->company }}</option>
                    @endforeach
                </select>
            </div>

            <div style="display:flex;gap:var(--space-3);margin-top:var(--space-6)">
                <button type="submit" class="btn btn-primary">{{ __('shared.save') }}</button>
                <a href="{{ route('admin.users.show', $user) }}" class="btn btn-secondary">{{ __('shared.cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
