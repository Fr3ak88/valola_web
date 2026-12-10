@extends('layouts.customer')

@section('title', __('Rechnung').' '.$invoice->rechnungsnummer)

@section('content')
<div class="page-header">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:var(--space-4)">
        <div>
            <div class="page-title">{{ $invoice->rechnungsnummer }}</div>
            <div class="page-subtitle">{{ __('crm.invoice_from', ['date' => $invoice->datum?->format('d.m.Y') ?? '—']) }}</div>
        </div>
        <a class="btn btn-primary" href="{{ route('customer.invoices.pdf', $invoice) }}"><i data-lucide="download" width="16" height="16"></i> {{ __('crm.download_pdf') }}</a>
    </div>
</div>

<div class="stats-row">
    <div class="stat-card"><div class="stat-label">{{ __('crm.total_amount') }}</div><div class="stat-value primary">{{ $invoice->betrag_formatted }}</div></div>
    <div class="stat-card"><div class="stat-label">{{ __('support.status') }}</div><div style="margin-top:var(--space-2)"><span class="status-badge {{ $invoice->statusBadgeClass() }}">{{ $invoice->statusLabel() }}</span></div></div>
    <div class="stat-card"><div class="stat-label">{{ __('crm.due_on') }}</div><div class="stat-value">{{ $invoice->faelligkeitsdatum?->format('d.m.Y') ?? '—' }}</div></div>
</div>

@if($mollieEnabled && !in_array($invoice->status, [\App\Models\Billing\Rechnung::STATUS_DRAFT, \App\Models\Billing\Rechnung::STATUS_BEZAHLT, \App\Models\Billing\Rechnung::STATUS_STORNIERT], true) && (float) $invoice->bruttobetrag > 0)
<form method="POST" action="{{ route('customer.invoices.payment.checkout', $invoice) }}" style="margin-top:var(--space-6)">
    @csrf
    <button class="btn btn-primary" type="submit"><i data-lucide="credit-card" width="16" height="16"></i> Jetzt online bezahlen</button>
</form>
@endif

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-title"><i data-lucide="list" width="16" height="16"></i> {{ __('crm.positions') }}</div>
    <table class="article-table">
        <thead><tr><th>{{ __('time.description') }}</th><th>{{ __('crm.quantity') }}</th><th>{{ __('crm.unit_price') }}</th><th>{{ __('crm.net') }}</th></tr></thead>
        <tbody>
            @foreach($invoice->positions as $position)
            <tr>
                <td>{{ $position->beschreibung }}</td>
                <td>{{ $position->menge }} {{ $position->einheit }}</td>
                <td>{{ number_format($position->einzelpreis, 2, ',', '.') }} €</td>
                <td>{{ number_format($position->nettobetrag, 2, ',', '.') }} €</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div style="margin-top:var(--space-6)"><a class="btn btn-secondary" href="{{ route('customer.invoices.index') }}">{{ __('crm.back_to_invoices') }}</a></div>
@endsection
