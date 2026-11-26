@extends('layouts.app')

@section('title', __('crm.new_customer'))

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ __('crm.new_customer') }}</div>
        <div class="page-subtitle">{{ __('crm.customer_account') }}</div>
    </div>
    <a href="{{ route('customers.index') }}" class="btn btn-secondary">
        <i data-lucide="arrow-left" width="16" height="16"></i> {{ __('crm.back') }}
    </a>
</div>

<div class="card" style="max-width: 50rem; margin: 0 auto;">
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-error">
                <i data-lucide="alert-circle" width="18" height="18" class="alert-icon"></i>
                <div>
                    <div class="alert-title">{{ __('crm.validation_error') }}</div>
                    <div class="alert-text">
                        <ul class="list-disc list-inside mt-1 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('customers.store') }}">
            @csrf

            @if(auth()->user()->isSuperadmin() && !empty($tenants))
            <div class="field" style="margin-bottom:var(--space-4)">
                <label>Tenant <span class="req">*</span></label>
                <select name="tenant_id" class="inp" required>
                    <option value="">Tenant wählen</option>
                    @foreach($tenants as $tenant)
                        <option value="{{ $tenant->id }}" {{ old('tenant_id') == $tenant->id ? 'selected' : '' }}>{{ $tenant->company }} ({{ $tenant->name }})</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div class="card-header" style="margin-bottom:var(--space-4);padding-bottom:var(--space-4);border-bottom:1px solid var(--color-border)">
                <div class="card-title">{{ __('crm.user_data') }}</div>
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>Name <span class="req">*</span></label>
                <input type="text" name="name" class="inp" placeholder="Max Mustermann" value="{{ old('name') }}" required autocomplete="name">
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>{{ __('crm.customer_number') }}</label>
                <input type="text" name="kundennummer" class="inp" placeholder="KD0001 ({{ __('crm.leave_blank_auto') }})" value="{{ old('kundennummer') }}">
                <div style="font-size:var(--text-xs);color:var(--color-text-muted);margin-top:var(--space-1)">{{ __('crm.leave_blank_auto') }}</div>
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>E-Mail <span class="req">*</span></label>
                <input type="email" name="email" class="inp" placeholder="max@mustermann.de" value="{{ old('email') }}" required autocomplete="email">
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>{{ __('shared.password') }} <span class="req">*</span></label>
                <input type="password" name="password" class="inp" placeholder="{{ __('crm.password_minimum') }}" autocomplete="new-password">
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>{{ __('shared.password_confirmation') }} <span class="req">*</span></label>
                <input type="password" name="password_confirmation" class="inp" placeholder="{{ __('crm.repeat_password') }}" autocomplete="new-password">
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="send_invite" value="1" class="inp" style="width:18px;height:18px" checked>
                    <span>{{ __('crm.send_invitation') }}</span>
                </label>
            </div>

            <div class="card-header" style="margin:var(--space-6) 0 var(--space-4);padding-bottom:var(--space-4);border-bottom:1px solid var(--color-border)">
                <div class="card-title">{{ __('crm.address_data') }}</div>
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>{{ __('crm.company') }}</label>
                <input type="text" name="company" class="inp" placeholder="Firmenname GmbH" value="{{ old('company') }}">
            </div>

            <div class="field" style="margin-bottom:var(--space-4)">
                <label>{{ __('crm.street') }}</label>
                <input type="text" name="street" class="inp" placeholder="Musterstraße 1" value="{{ old('street') }}">
            </div>

            <div class="mobile-stack" style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4);margin-bottom:var(--space-4)">
                <div class="field" style="margin-bottom:0">
                    <label>{{ __('crm.zip') }}</label>
                    <input type="text" name="zip" class="inp" placeholder="12345" value="{{ old('zip') }}">
                </div>
                <div class="field" style="margin-bottom:0">
                    <label>{{ __('crm.city') }}</label>
                    <input type="text" name="city" class="inp" placeholder="Berlin" value="{{ old('city') }}">
                </div>
            </div>

            <div class="mobile-stack" style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)">
                <div class="field" style="margin-bottom:0">
                    <label>{{ __('crm.country') }}</label>
                    <select name="country" class="inp">
                        <option value="DE" {{ old('country', 'DE') === 'DE' ? 'selected' : '' }}>{{ __('crm.germany') }}</option>
                        <option value="AT" {{ old('country') === 'AT' ? 'selected' : '' }}>{{ __('crm.austria') }}</option>
                        <option value="CH" {{ old('country') === 'CH' ? 'selected' : '' }}>{{ __('crm.switzerland') }}</option>
                    </select>
                </div>
                <div class="field" style="margin-bottom:0">
                    <label>{{ __('crm.phone') }}</label>
                    <input type="tel" name="phone" class="inp" placeholder="+49 170 1234567" value="{{ old('phone') }}">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:var(--space-6)">
                <i data-lucide="user-plus" width="16" height="16"></i> {{ __('crm.create_customer') }}
            </button>
        </form>
    </div>
</div>
@endsection
