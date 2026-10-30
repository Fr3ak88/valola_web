<?php

namespace App\Notifications\Channels;

use App\Models\PushSubscription;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class WebPushChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $publicKey = config('webpush.public_key');
        $privateKey = config('webpush.private_key');

        if (! $publicKey || ! $privateKey) {
            return;
        }

        $payload = $notification->toArray($notifiable);
        $message = json_encode([
            'title' => $payload['title'] ?? config('app.name'),
            'body' => $payload['message'] ?? '',
            'url' => $payload['url'] ?? '/dashboard',
        ], JSON_THROW_ON_ERROR);

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => config('webpush.subject'),
                    'publicKey' => $publicKey,
                    'privateKey' => $privateKey,
                ],
            ]);

            $notifiable->pushSubscriptions()->each(function (PushSubscription $subscription) use ($webPush, $message): void {
                $report = $webPush->sendOneNotification(Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                    'contentEncoding' => $subscription->content_encoding,
                ]), $message, ['TTL' => 60]);

                if ($report->isSubscriptionExpired()) {
                    $subscription->delete();
                }
            });
        } catch (Throwable $exception) {
            Log::warning('Web Push notification could not be sent.', ['exception' => $exception]);
        }
    }
}
