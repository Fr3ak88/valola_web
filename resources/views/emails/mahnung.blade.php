<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('billing.reminder_email_subject', ['count' => $rechnung->mahnungen_count + 1, 'number' => $rechnung->rechnungsnummer]) }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #333; line-height: 1.6; margin: 0; padding: 0; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; }
        .header { background: #c0392b; color: #fff; padding: 30px; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .header p { margin: 5px 0 0; opacity: 0.85; font-size: 14px; }
        .content { padding: 30px; }
        .greeting { font-size: 16px; margin-bottom: 20px; }
        .alert { background: #fdf2f2; border: 1px solid #f5c6cb; border-radius: 6px; padding: 15px; margin: 20px 0; color: #721c24; }
        .invoice-box { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 6px; padding: 20px; margin: 20px 0; }
        .totals { margin-top: 15px; text-align: right; }
        .totals .row { display: flex; justify-content: space-between; padding: 4px 0; font-size: 14px; }
        .totals .row.muted { color: #666; }
        .totals .divider { height: 1px; background: #dee2e6; margin: 8px 0; }
        .totals .row.total { font-weight: 700; font-size: 16px; color: #c0392b; }
        .footer { padding: 20px 30px; background: #f8f9fa; border-top: 1px solid #e9ecef; font-size: 12px; color: #666; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ __('billing.reminder') }} {{ $rechnung->mahnungen_count + 1 }}</h1>
            <p>{{ __('billing.invoice') }} {{ $rechnung->rechnungsnummer }}</p>
        </div>

        <div class="content">
            <div class="greeting">
                {{ __('billing.greeting', ['name' => $rechnung->kunde_name ?? $rechnung->kunde_firma ?? __('billing.customer_fallback')]) }}
            </div>

            <div class="alert">
                {{ __('billing.reminder_overdue', ['days' => $rechnung->daysOverdue()]) }}
            </div>

            <p>
                {{ __('billing.invoice_number') }} <strong>{{ $rechnung->rechnungsnummer }}</strong><br>
                {{ __('billing.invoice_date') }}: {{ $rechnung->datum->format('d.m.Y') }}<br>
                {{ __('billing.due_date') }}: {{ $rechnung->faelligkeitsdatum->format('d.m.Y') }}
            </p>

            @if($customText)
            <div class="invoice-box">
                {!! nl2br(e($customText)) !!}
            </div>
            @endif

            <div class="invoice-box">
                <div class="totals">
                    <div class="row muted">
                        <span>{{ __('billing.net_amount') }}</span>
                        <span>{{ number_format($rechnung->nettobetrag, 2, ',', '.') }} €</span>
                    </div>
                    @foreach($rechnung->steuerAufschluesselung() as $steuer)
                    <div class="row muted">
                        <span>{{ __('billing.vat') }} {{ number_format($steuer['satz'], 0, ',', '.') }}%</span>
                        <span>{{ number_format($steuer['steuer'], 2, ',', '.') }} €</span>
                    </div>
                    @endforeach
                    <div class="divider"></div>
                    <div class="row total">
                        <span>{{ __('billing.total_amount') }}</span>
                        <span>{{ number_format($rechnung->bruttobetrag, 2, ',', '.') }} €</span>
                    </div>
                </div>
            </div>

            <p>
                {{ __('billing.reminder_payment_request', ['number' => $rechnung->rechnungsnummer]) }}
            </p>

            @if($rechnung->iban)
            <div class="invoice-box">
                <strong>{{ __('billing.bank_details') }}</strong><br>
                @if($rechnung->bank_name){{ $rechnung->bank_name }}<br>@endif
                IBAN: {{ $rechnung->iban }}<br>
                @if($rechnung->bic)BIC: {{ $rechnung->bic }}<br>@endif
                {{ __('billing.purpose') }}: {{ $rechnung->rechnungsnummer }}
            </div>
            @endif
        </div>

        <div class="footer">
            {{ $tenant->company ?? $tenant->name }}<br>
            {{ $tenant->street }}, {{ $tenant->zip }} {{ $tenant->city }}<br>
            @if($tenant->ust_id)USt-IdNr.: {{ $tenant->ust_id }}<br>@endif
            @if($tenant->steuernummer)St-Nr.: {{ $tenant->steuernummer }}@endif
        </div>
    </div>
</body>
</html>
