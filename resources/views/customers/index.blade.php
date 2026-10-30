@extends('layouts.app')

@section('title', __('crm.customer_list'))

@section('content')
<div class="page-header">
    <div style="display:flex;align-items:center;justify-content:space-between;width:100%;flex-wrap:wrap;gap:var(--space-4)">
        <div>
            <div class="page-title">{{ __('crm.customer_list') }}</div>
            <div class="page-subtitle">{{ __('crm.customer_count', ['count' => $customers->count()]) }}</div>
        </div>
        <a href="{{ route('customers.create') }}" class="btn btn-primary">
            <i data-lucide="plus" width="16" height="16"></i> {{ __('crm.new_customer') }}
        </a>
    </div>
</div>

@if($customers->isEmpty())
<div class="card" style="max-width:600px;margin:0 auto">
    <div class="card-body" style="text-align:center;padding:var(--space-12) var(--space-6)">
        <i data-lucide="users" width="64" height="64" style="color:var(--color-text-faint);margin-bottom:var(--space-4)"></i>
        <h3 style="margin:0 0 var(--space-2);color:var(--color-text)">{{ __('crm.no_customers') }}</h3>
        <p style="color:var(--color-text-muted);margin:0 0 var(--space-6)">{{ __('crm.create_first_customer') }}</p>
        <a href="{{ route('customers.create') }}" class="btn btn-primary">
            <i data-lucide="plus" width="16" height="16"></i> {{ __('crm.create_first_customer') }}
        </a>
    </div>
</div>
@else
<div class="card">
    <div class="card-body" style="padding:0">
        <div style="overflow-x:auto">
            <table class="data-table" style="width:100%;border-collapse:collapse">
                <thead>
                    <tr style="background:var(--color-surface-2);border-bottom:1px solid var(--color-border)">
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">{{ __('crm.customer_number_short') }}</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">{{ __('crm.name') }}</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">{{ __('crm.email') }}</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">{{ __('crm.phone') }}</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">{{ __('crm.company') }}</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">{{ __('crm.address') }}</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">{{ __('crm.created') }}</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:right;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($customers as $customer)
                    <tr style="border-bottom:1px solid var(--color-border);transition:background var(--transition)">
                        <td style="padding:var(--space-3) var(--space-4)">
                            <a href="{{ route('customers.show', $customer) }}" style="font-weight:500;color:var(--color-text);text-decoration:none;font-family:var(--font-mono);font-size:var(--text-sm)">{{ $customer->kundennummer ?? '—' }}</a>
                        </td>
                        <td style="padding:var(--space-3) var(--space-4)">
                            <a href="{{ route('customers.show', $customer) }}" style="font-weight:500;color:var(--color-text);text-decoration:none">{{ $customer->name ?? '—' }}</a>
                        </td>
                        <td style="padding:var(--space-3) var(--space-4);color:var(--color-text-muted);font-size:var(--text-sm)">{{ $customer->email }}</td>
                        <td style="padding:var(--space-3) var(--space-4);color:var(--color-text-muted);font-size:var(--text-sm)">{{ $customer->phone ?? '—' }}</td>
                        <td style="padding:var(--space-3) var(--space-4);font-size:var(--text-sm)">{{ $customer->company ?? '—' }}</td>
                        <td style="padding:var(--space-3) var(--space-4);font-size:var(--text-sm);color:var(--color-text-muted)">
                            @if($customer->street)
                                {{ $customer->street }}, {{ $customer->zip }} {{ $customer->city }}
                            @else
                                —
                            @endif
                        </td>
                        <td style="padding:var(--space-3) var(--space-4);font-size:var(--text-sm);color:var(--color-text-muted);font-family:var(--font-mono)">{{ $customer->created_at->format('d.m.Y H:i') }}</td>
                        <td style="padding:var(--space-3) var(--space-4);text-align:right">
                            <a href="{{ route('customers.show', $customer) }}" class="btn btn-sm btn-secondary" style="padding:var(--space-2) var(--space-3);font-size:var(--text-sm)">{{ __('crm.details') }}</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
@endsection