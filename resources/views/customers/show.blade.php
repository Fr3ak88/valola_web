@extends('layouts.app')

@section('title', $customer->email)

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ $customer->name ?? $customer->email }}</div>
        <div class="page-subtitle">{{ __('crm.customer_since', ['date' => $customer->created_at->format('d.m.Y')]) }}</div>
    </div>
    <a href="{{ route('customers.index') }}" class="btn btn-secondary">
        <i data-lucide="arrow-left" width="16" height="16"></i> {{ __('crm.back') }}
    </a>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">{{ __('crm.user_data') }}</div>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('customers.update', $customer) }}">
            @csrf
            @method('PUT')
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:var(--space-4)">
                <div class="field">
                    <label class="form-label">{{ __('crm.customer_number') }}</label>
                    <input type="text" name="kundennummer" class="form-input" value="{{ $customer->kundennummer }}" placeholder="KD0001">
                </div>
                <div class="field">
                    <label class="form-label">{{ __('crm.name') }}</label>
                    <input type="text" name="name" class="form-input" value="{{ $customer->name }}" placeholder="Kundenname">
                </div>
                <div class="field">
                    <label class="form-label">E-Mail</label>
                    <input type="email" name="email" class="form-input" value="{{ $customer->email }}" required>
                </div>
                <div class="field">
                    <label class="form-label">{{ __('crm.phone') }}</label>
                    <input type="text" name="phone" class="form-input" value="{{ $customer->phone }}" placeholder="+49 ...">
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top:var(--space-4)">{{ __('crm.save') }}</button>
        </form>
    </div>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-header"><div class="card-title">{{ __('crm.customer_portal') }}</div></div>
    <div class="card-body">
        @if($customer->invite_accepted)
            <span class="status-badge status-ok">{{ __('crm.account_activated') }}</span>
            <form method="POST" action="{{ route('customers.resend-invitation', $customer) }}" style="margin-top:var(--space-4)">
                @csrf
                <button type="submit" class="btn btn-secondary"><i data-lucide="key-round" width="16" height="16"></i> {{ __('crm.reset_password') }}</button>
            </form>
        @else
            <p style="margin-bottom:var(--space-4);color:var(--color-text-muted)">{{ __('crm.account_not_activated') }}</p>
            <form method="POST" action="{{ route('customers.resend-invitation', $customer) }}">
                @csrf
                <button type="submit" class="btn btn-primary"><i data-lucide="send" width="16" height="16"></i> {{ __('crm.resend_invitation') }}</button>
            </form>
        @endif
    </div>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-header">
        <div class="card-title">{{ __('crm.address_data') }}</div>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('customers.update', $customer) }}">
            @csrf
            @method('PUT')
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:var(--space-4)">
                <div class="field">
                    <label class="form-label">{{ __('crm.company') }}</label>
                    <input type="text" name="company" class="form-input" value="{{ $customer->company }}" placeholder="Firmenname">
                </div>
                <div class="field">
                    <label class="form-label">{{ __('crm.street') }}</label>
                    <input type="text" name="street" class="form-input" value="{{ $customer->street }}" placeholder="Musterstraße 1">
                </div>
                <div class="field">
                    <label class="form-label">{{ __('crm.zip') }}</label>
                    <input type="text" name="zip" class="form-input" value="{{ $customer->zip }}" placeholder="12345">
                </div>
                <div class="field">
                    <label class="form-label">{{ __('crm.city') }}</label>
                    <input type="text" name="city" class="form-input" value="{{ $customer->city }}" placeholder="Berlin">
                </div>
                <div class="field">
                    <label class="form-label">{{ __('crm.country') }}</label>
                    <select name="country" class="form-input">
                        <option value="DE" {{ $customer->country === 'DE' ? 'selected' : '' }}>{{ __('crm.germany') }}</option>
                        <option value="AT" {{ $customer->country === 'AT' ? 'selected' : '' }}>{{ __('crm.austria') }}</option>
                        <option value="CH" {{ $customer->country === 'CH' ? 'selected' : '' }}>{{ __('crm.switzerland') }}</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top:var(--space-4)">{{ __('crm.save_address') }}</button>
        </form>
    </div>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-body">
        <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('{{ __('crm.confirm_delete_customer') }}')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">{{ __('crm.delete_customer') }}</button>
        </form>
    </div>
</div>
@endsection
