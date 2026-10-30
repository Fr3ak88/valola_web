@extends('layouts.admin')

@section('title', __('shared.companies_list') . ' — Admin')

@section('content')
<div class="page-header">
    <div class="page-title">{{ __('shared.companies_list') }}</div>
    <div class="page-subtitle">{{ __('shared.all_companies') }}</div>
</div>

<div class="action-bar">
    <div class="action-bar-left">
        <span class="article-sku">{{ __('shared.company_count', ['count' => $tenants->count()]) }}</span>
    </div>
    <div class="action-bar-right">
        <a href="{{ route('admin.tenants.create') }}" class="btn btn-primary">
            <i data-lucide="plus" width="16" height="16"></i> {{ __('shared.new_company') }}
        </a>
    </div>
</div>

<div class="card">
    @if($tenants->isEmpty())
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
            {{ __('shared.no_companies') }}
        </div>
    @else
        <table class="article-table">
            <thead>
                <tr>
                    <th>{{ __('shared.company_name_label') }}</th>
                    <th>{{ __('shared.domain') }}</th>
                    <th>{{ __('shared.zip_city') }}</th>
                    <th>{{ __('shared.country_label') }}</th>
                    <th>{{ __('shared.billing_label') }}</th>
                    <th>{{ __('shared.users') }}</th>
                    <th style="text-align:right">{{ __('shared.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($tenants as $tenant)
                <tr>
                    <td><b>{{ $tenant->company }}</b><br><span class="article-sku">{{ $tenant->name }}</span></td>
                    <td><span class="article-sku">{{ $tenant->domain ?? '—' }}</span></td>
                    <td>{{ $tenant->zip }} {{ $tenant->city }}</td>
                    <td class="article-sku">{{ $tenant->country }}</td>
                    <td><span class="status-badge status-ok">{{ $tenant->billingUser?->plan === 'free' ? 'Free' : ($tenant->billingUser?->licensed_users ?? 1) . __('shared.licensed_users_text') }}</span></td>
                    <td style="font-family:var(--font-mono)">{{ $tenant->users_count }}</td>
                    <td style="text-align:right">
                        <a href="{{ route('admin.tenants.show', $tenant) }}" class="btn btn-sm btn-secondary">{{ __('shared.details') }}</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
