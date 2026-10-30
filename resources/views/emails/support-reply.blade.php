<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('support.ticket') }} #{{ $ticket->id }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #333; line-height: 1.6; margin: 0; padding: 0; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; }
        .header { background: #01696f; color: #fff; padding: 30px; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .header p { margin: 5px 0 0; opacity: 0.85; font-size: 14px; }
        .content { padding: 30px; }
        .ticket-info { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 6px; padding: 16px; margin: 20px 0; }
        .ticket-info .row { display: flex; justify-content: space-between; padding: 4px 0; font-size: 14px; }
        .ticket-info .label { color: #666; }
        .message-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; padding: 20px; margin: 20px 0; }
        .message-box .sender { font-weight: 600; color: #166534; margin-bottom: 8px; font-size: 14px; }
        .message-box .text { white-space: pre-wrap; line-height: 1.6; }
        .footer { padding: 20px 30px; background: #f8f9fa; border-top: 1px solid #e9ecef; font-size: 12px; color: #666; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ __('support.tickets') }}</h1>
            <p>#{{ $ticket->id }} - {{ $ticket->subject }}</p>
        </div>

        <div class="content">
            <div class="ticket-info">
                <div class="row">
                    <span class="label">{{ __('support.status') }}:</span>
                    <span>{{ $ticket->status_label }}</span>
                </div>
                <div class="row">
                    <span class="label">{{ __('support.category') }}:</span>
                    <span>{{ $ticket->category }}</span>
                </div>
                <div class="row">
                    <span class="label">{{ __('support.priority') }}:</span>
                    <span>{{ $ticket->priority_label }}</span>
                </div>
            </div>

            <div class="message-box">
                <div class="sender">{{ __('support.reply_from', ['name' => $message->sender_name ?? __('support.support')]) }}</div>
                <div class="text">{{ $message->message }}</div>
            </div>

            <p style="font-size:14px;color:#666;margin-top:20px">
                {{ __('support.reply_notice') }}
            </p>
        </div>

        <div class="footer">
            {{ $tenant->company ?? $tenant->name }}<br>
            @if($tenant->street){{ $tenant->street }}, {{ $tenant->zip }} {{ $tenant->city }}<br>@endif
            @if($tenant->ust_id)USt-IdNr.: {{ $tenant->ust_id }}<br>@endif
            @if($tenant->steuernummer)St-Nr.: {{ $tenant->steuernummer }}@endif
        </div>
    </div>
</body>
</html>
