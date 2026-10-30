<?php

namespace App\Notifications;

use App\Models\Support\SupportTicket;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SupportTicketActivity extends Notification
{
    use Queueable;

    public function __construct(
        private readonly SupportTicket $ticket,
        private readonly string $message,
        private readonly ?string $url = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'tenant_id' => $this->ticket->tenant_id,
            'title' => __('support.notification_title'),
            'message' => $this->message,
            'url' => $this->url ?? '/support/'.$this->ticket->id,
        ];
    }
}
