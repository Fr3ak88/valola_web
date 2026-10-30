@extends('layouts.admin')

@section('title', $user->name . ' — Admin')

@section('content')
<div class="page-header">
    <div class="page-title">{{ $user->name }}</div>
    <div class="page-subtitle">{{ __('shared.user_details') }}</div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-6)">
    <div class="card">
        <div class="card-title">
            <i data-lucide="user" width="16" height="16"></i> {{ __('shared.user_data') }}
        </div>
        <table class="article-table">
            <tbody>
                <tr><td style="width:140px;color:var(--color-text-muted)">{{ __('shared.name') }}</td><td><b>{{ $user->name }}</b></td></tr>
                <tr><td style="color:var(--color-text-muted)">{{ __('shared.email') }}</td><td>{{ $user->email }}</td></tr>
                <tr><td style="color:var(--color-text-muted)">{{ __('shared.registered') }}</td><td>{{ $user->created_at->format('d.m.Y H:i') }}</td></tr>
                <tr>
                    <td style="color:var(--color-text-muted)">{{ __('shared.status_label') }}</td>
                    <td>
                        @if($user->role === 'superadmin')
                            <span class="status-badge status-ok"><i data-lucide="shield" width="10" height="10"></i> {{ __('shared.superadmin_label') }}</span>
                        @elseif($user->role === 'firmenadmin')
                            <span class="status-badge status-warn"><i data-lucide="shield" width="10" height="10"></i> {{ __('shared.firmenadmin_label') }}</span>
                        @else
                            <span class="status-badge status-pending">{{ __('shared.user_label') }}</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-title">
            <i data-lucide="building-2" width="16" height="16"></i> {{ __('shared.company_details') }}
        </div>
        @if($user->tenant)
            <table class="article-table">
                <tbody>
                    <tr><td style="width:140px;color:var(--color-text-muted)">{{ __('shared.company_name_label') }}</td><td><b>{{ $user->tenant->company }}</b></td></tr>
                    <tr><td style="color:var(--color-text-muted)">{{ __('shared.name') }}</td><td>{{ $user->tenant->name }}</td></tr>
                    <tr><td style="color:var(--color-text-muted)">{{ __('shared.street_label') }}</td><td>{{ $user->tenant->street }}</td></tr>
                    <tr><td style="color:var(--color-text-muted)">{{ __('shared.zip_city') }}</td><td>{{ $user->tenant->zip }} {{ $user->tenant->city }}</td></tr>
                    <tr><td style="color:var(--color-text-muted)">{{ __('shared.country_label') }}</td><td>{{ $user->tenant->country }}</td></tr>
                    <tr><td style="color:var(--color-text-muted)">{{ __('shared.phone_label') }}</td><td>{{ $user->tenant->phone }}</td></tr>
                    <tr><td style="color:var(--color-text-muted)">{{ __('shared.billing_label') }}</td><td><span class="status-badge status-ok">{{ $user->tenant->billingUser?->plan === 'free' ? 'Free' : ($user->tenant->billingUser?->licensed_users ?? 1) . __('shared.licensed_users_text') }}</span></td></tr>
                </tbody>
            </table>
        @else
            <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
                {{ __('shared.no_company') }}
            </div>
        @endif
    </div>
</div>

<div style="margin-top:var(--space-6);display:flex;gap:var(--space-3)">
    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary">
        <i data-lucide="pencil" width="16" height="16"></i> {{ __('shared.edit') }}
    </a>
    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">
        <i data-lucide="arrow-left" width="16" height="16"></i> {{ __('shared.back_to_overview') }}
    </a>
</div>
@endsection
