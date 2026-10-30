@extends('layouts.app')

@section('title', __('crm.edit_customer'))

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ __('crm.edit_customer') }}</div>
        <div class="page-subtitle">{{ $customer->email }}</div>
    </div>
    <a href="{{ route('customers.index') }}" class="btn btn-secondary">
        <i data-lucide="arrow-left" width="16" height="16"></i> {{ __('crm.back') }}
    </a>
</div>

<div class="card" style="max-width:32rem">
    <div class="card-header">
        <div class="card-title">{{ __('crm.customer_data') }}</div>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('customers.update', $customer) }}">
            @csrf
            @method('PUT')
            <div class="space-y-4">
                <div class="field">
                    <label class="form-label">{{ __('crm.customer_number') }}</label>
                    <input type="text" name="kundennummer" class="form-input" value="{{ $customer->kundennummer }}" placeholder="KD0001">
                </div>
                <div class="field">
                    <label class="form-label">{{ __('crm.name') }}</label>
                    <input type="text" name="name" class="form-input" value="{{ $customer->name }}" placeholder="Kundenname">
                </div>
                <div class="field">
                    <label class="form-label">E-Mail <span class="req">*</span></label>
                    <input type="email" name="email" class="form-input" value="{{ $customer->email }}" required>
                </div>
                <div class="field">
                    <label class="form-label">{{ __('crm.phone') }}</label>
                    <input type="text" name="phone" class="form-input" value="{{ $customer->phone }}" placeholder="+49 ...">
                </div>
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
                        <option value="DE" @selected($customer->country === 'DE')>{{ __('crm.germany') }}</option>
                        <option value="AT" @selected($customer->country === 'AT')>{{ __('crm.austria') }}</option>
                        <option value="CH" @selected($customer->country === 'CH')>{{ __('crm.switzerland') }}</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:var(--space-4)">{{ __('crm.save') }}</button>
        </form>
    </div>
</div>

<div class="card mt-4" style="max-width:32rem">
    <div class="card-body">
        <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('{{ __('crm.confirm_delete_customer') }}')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger" style="width:100%">{{ __('crm.delete_customer') }}</button>
        </form>
    </div>
</div>
@endsection
