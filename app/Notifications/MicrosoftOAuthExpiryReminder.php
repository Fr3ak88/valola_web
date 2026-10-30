<?php

namespace App\Notifications;

use App\Notifications\Channels\WebPushChannel;
use Illuminate\Notifications\Notification;

class MicrosoftOAuthExpiryReminder extends Notification
{
    public function __construct(private readonly string $expiresAt) {}

    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'tenant_id' => $notifiable->tenant_id,
            'title' => 'Microsoft OAuth aktualisieren',
            'message' => "Das Microsoft Client-Secret läuft am {$this->expiresAt} ab.",
            'url' => '/admin/system/email-oauth',
        ];
    }
}
