@extends('layouts.customer')

@section('title', __('crm.invoices'))

@section('content')
<div class="page-header">
    <div class="page-title">{{ __('crm.invoices') }}</div><div class="page-subtitle">{{ __('crm.invoices_subtitle') }}</div>
</div>

<div class="card">
    @if($invoices->isEmpty())
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
            <i data-lucide="receipt-text" width="48" height="48" style="margin-bottom:var(--space-3);opacity:.5"></i>
            <p style="font-size:var(--text-lg)">{{ __('crm.no_invoices') }}</p>
        </div>
    @else
        <div class="table-scroll"><table class="article-table">
            <thead>
                <tr>
                    <th>{{ __('crm.number') }}</th><th>{{ __('time.date') }}</th><th>{{ __('crm.due') }}</th><th>{{ __('crm.amount') }}</th><th>{{ __('support.status') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoices as $invoice)
                <tr>
                    <td class="article-sku"><b>{{ $invoice->rechnungsnummer }}</b></td>
                    <td>{{ $invoice->datum?->format('d.m.Y') ?? '—' }}</td>
                    <td>{{ $invoice->faelligkeitsdatum?->format('d.m.Y') ?? '—' }}</td>
                    <td><b>{{ $invoice->betrag_formatted }}</b></td>
                    <td><span class="status-badge {{ $invoice->statusBadgeClass() }}">{{ $invoice->statusLabel() }}</span></td>
                    <td style="text-align:right"><a class="btn btn-sm btn-secondary" href="{{ route('customer.invoices.show', $invoice) }}">{{ __('support.details') }}</a></td>
                </tr>
                @endforeach
            </tbody>
        </table></div>
        @if($invoices->hasPages())
            <div style="padding:var(--space-4)">{{ $invoices->links() }}</div>
        @endif
    @endif
</div>
@endsection
