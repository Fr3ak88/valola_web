<?php

namespace App\Services\Email;

use App\Models\Email\EmailClientAccount;
use App\Models\Email\EmailClientMessage;
use App\Models\Email\EmailClientStorage;
use App\Models\Email\EmailStorageAddOn;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class EmailClientSyncService
{
    private const GIGABYTE = 1073741824;

    public function sync(EmailClientAccount $account, ?string $folderId = null): array
    {
        $storage = EmailClientStorage::firstOrCreate(['account_id' => $account->id]);
        $limit = $this->limitForCurrentTenant($account->id);
        $mailbox = app(EmailClientMailboxService::class);
        $token = $account->oauth_provider ? $mailbox->accessToken($account) : null;
        $messages = ! $account->oauth_provider
            ? $mailbox->manualMessages($account, $folderId)
            : ($account->oauth_provider === 'google'
                ? $this->googleMessages($token, $folderId)
                : $this->microsoftMessages($token, $folderId));
        $saved = 0;
        $quotaReached = false;

        foreach ($messages as $message) {
            if (EmailClientMessage::where('account_id', $account->id)->where('provider_message_id', $message['id'])->exists()) {
                continue;
            }

            $mime = ! $account->oauth_provider
                ? $mailbox->manualMime($account, $message['id'], $message['folder_id'] ?? null)
                : ($account->oauth_provider === 'google'
                    ? $this->googleMime($token, $message['id'])
                    : $this->microsoftMime($token, $message['id']));
            $bytes = strlen($mime);

            if ($storage->used_bytes + $bytes > $limit) {
                $quotaReached = true;
                break;
            }

            $providerMessageId = $message['id'];
            unset($message['id']);

            $path = 'email-client/'.$account->tenant_id.'/'.$account->id.'/'.$providerMessageId.'.eml';
            Storage::disk('local')->put($path, $mime);
            $message += $this->mimeMetadata($mime);
            $now = now();
            $created = EmailClientMessage::insertOrIgnore($message + [
                'account_id' => $account->id,
                'provider' => $account->oauth_provider ?: 'manual',
                'provider_message_id' => $providerMessageId,
                'size_bytes' => $bytes,
                'mime_path' => $path,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($created === 0) {
                continue;
            }

            $storage->increment('used_bytes', $bytes);
            $saved++;
        }

        $storage->forceFill(['last_synced_at' => now()])->save();

        return compact('saved', 'quotaReached', 'limit') + ['used' => $storage->fresh()->used_bytes];
    }

    public function limitForCurrentTenant(?int $accountId = null): int
    {
        $gigabytes = 1 + EmailStorageAddOn::where('tenant_id', $accountId ? EmailClientAccount::find($accountId)?->tenant_id : auth()->user()?->tenant_id)
            ->where('status', 'active')
            ->when($accountId !== null, fn ($query) => $query->where(fn ($query) => $query->where('email_client_account_id', $accountId)->orWhereNull('email_client_account_id')))
            ->sum('gigabytes');

        return $gigabytes * self::GIGABYTE;
    }

    private function googleMessages(string $token, ?string $folderId): array
    {
        $parameters = ['maxResults' => 100];
        if ($folderId) {
            $parameters['labelIds'] = $folderId;
        }
        $response = Http::withToken($token)->get('https://gmail.googleapis.com/gmail/v1/users/me/messages', $parameters);
        if (! $response->successful()) {
            throw new \RuntimeException($response->json('error.message') ?? 'Google-E-Mails konnten nicht geladen werden.');
        }

        return collect($response->json('messages', []))->map(fn (array $item) => ['id' => $item['id'], 'thread_id' => $item['threadId'] ?? null, 'folder_id' => $folderId])->all();
    }

    private function googleMime(string $token, string $id): string
    {
        $response = Http::withToken($token)->get("https://gmail.googleapis.com/gmail/v1/users/me/messages/{$id}", ['format' => 'raw']);
        if (! $response->successful()) {
            throw new \RuntimeException('Google-E-Mail konnte nicht geladen werden.');
        }

        return base64_decode(strtr((string) $response->json('raw'), '-_', '+/'), true) ?: '';
    }

    private function microsoftMessages(string $token, ?string $folderId): array
    {
        $url = $folderId
            ? "https://graph.microsoft.com/v1.0/me/mailFolders/{$folderId}/messages"
            : 'https://graph.microsoft.com/v1.0/me/messages';
        $response = Http::withToken($token)->get($url, [
            '$top' => 100, '$select' => 'id,conversationId,parentFolderId,subject,from,toRecipients,receivedDateTime', '$orderby' => 'receivedDateTime DESC',
        ]);
        if (! $response->successful()) {
            throw new \RuntimeException('Microsoft-E-Mails konnten nicht geladen werden.');
        }

        return collect($response->json('value', []))->map(fn (array $item) => [
            'id' => $item['id'], 'thread_id' => $item['conversationId'] ?? null, 'folder_id' => $item['parentFolderId'] ?? null,
            'subject' => $item['subject'] ?? null, 'from_address' => data_get($item, 'from.emailAddress.address'), 'from_name' => data_get($item, 'from.emailAddress.name'),
            'to_addresses' => collect($item['toRecipients'] ?? [])->pluck('emailAddress.address')->implode(', '), 'received_at' => $item['receivedDateTime'] ?? null,
        ])->all();
    }

    private function microsoftMime(string $token, string $id): string
    {
        $response = Http::withToken($token)->withHeaders(['Accept' => 'message/rfc822'])->get("https://graph.microsoft.com/v1.0/me/messages/{$id}/\$value");
        if (! $response->successful()) {
            throw new \RuntimeException('Microsoft-E-Mail konnte nicht geladen werden.');
        }

        return $response->body();
    }

    private function mimeMetadata(string $mime): array
    {
        preg_match('/^Subject:\s*(.+)$/mi', $mime, $subject);
        preg_match('/^From:\s*(?:([^<]*)<)?([^>\s]+@[^>\s]+)>?/mi', $mime, $from);
        preg_match('/^To:\s*(.+)$/mi', $mime, $to);
        preg_match('/^Date:\s*(.+)$/mi', $mime, $date);

        $timestamp = isset($date[1]) ? strtotime($date[1]) : false;

        return array_filter([
            'subject' => isset($subject[1]) ? trim($subject[1]) : null,
            'from_name' => isset($from[1]) ? trim(trim($from[1]), '" ') : null,
            'from_address' => $from[2] ?? null,
            'to_addresses' => isset($to[1]) ? trim($to[1]) : null,
            'received_at' => $timestamp !== false ? date('c', $timestamp) : null,
        ], fn ($value) => $value !== null);
    }
}
