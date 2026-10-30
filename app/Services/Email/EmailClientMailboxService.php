<?php

namespace App\Services\Email;

use App\Models\Email\EmailClientAccount;
use App\Models\Email\EmailOAuthProvider;
use App\Traits\Encryptable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PhpImap\Mailbox;

class EmailClientMailboxService
{
    use Encryptable;

    public function folders(EmailClientAccount $account): array
    {
        if (! $account->oauth_provider) {
            return $this->manualFolders($account);
        }

        $accessToken = $this->accessToken($account);

        return match ($account->oauth_provider) {
            'google' => $this->googleFolders($accessToken),
            'microsoft' => $this->microsoftFolders($accessToken),
            default => [],
        };
    }

    public function accessToken(EmailClientAccount $account): string
    {
        $provider = $account->oauth_provider;
        $credentials = EmailOAuthProvider::where('provider', $provider)->firstOrFail();
        $refreshToken = $this->decryptIfPresent($account->oauth_refresh_token);

        $response = Http::asForm()->post(
            $provider === 'google'
                ? 'https://oauth2.googleapis.com/token'
                : 'https://login.microsoftonline.com/common/oauth2/v2.0/token',
            [
                'client_id' => $credentials->client_id,
                'client_secret' => $this->decryptIfPresent($credentials->client_secret),
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
            ],
        );

        if (! $response->successful() || ! $response->json('access_token')) {
            throw new \RuntimeException(__('email.account_access_expired'));
        }

        return $response->json('access_token');
    }

    public function trashMessage(EmailClientAccount $account, string $messageId, ?string $folderId = null): void
    {
        if (! $account->oauth_provider) {
            $mailbox = $this->manualMailbox($account, $folderId ?: $account->imap_folder ?: 'INBOX');
            if (! $mailbox->deleteMail($messageId) || ! $mailbox->expungeDeletedMails()) {
                throw new \RuntimeException(__('email.message_delete_failed'));
            }

            return;
        }

        $response = $account->oauth_provider === 'google'
            ? Http::withToken($this->accessToken($account))->post("https://gmail.googleapis.com/gmail/v1/users/me/messages/{$messageId}/trash")
            : Http::withToken($this->accessToken($account))->delete("https://graph.microsoft.com/v1.0/me/messages/{$messageId}");

        if (! $response->successful()) {
            throw new \RuntimeException(__('email.message_delete_failed'));
        }
    }

    public function sendMessage(EmailClientAccount $account, string $recipient, string $subject, string $body): void
    {
        if (! $account->oauth_provider) {
            $this->sendManualMessage($account, $recipient, $subject, $body);

            return;
        }

        $token = $this->accessToken($account);

        if ($account->oauth_provider === 'google') {
            $raw = "To: {$recipient}\r\nSubject: {$subject}\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n{$body}";
            $response = Http::withToken($token)->post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', [
                'raw' => rtrim(strtr(base64_encode($raw), '+/', '-_'), '='),
            ]);
        } else {
            $response = Http::withToken($token)->post('https://graph.microsoft.com/v1.0/me/sendMail', [
                'message' => [
                    'subject' => $subject,
                    'body' => ['contentType' => 'Text', 'content' => $body],
                    'toRecipients' => [['emailAddress' => ['address' => $recipient]]],
                ],
            ]);
        }

        if (! $response->successful()) {
            throw new \RuntimeException(__('email.message_send_failed'));
        }
    }

    private function googleFolders(string $accessToken): array
    {
        $response = Http::withToken($accessToken)->get('https://gmail.googleapis.com/gmail/v1/users/me/labels');

        if (! $response->successful()) {
            throw new \RuntimeException($response->json('error.message') ?? 'Google-Ordner konnten nicht geladen werden.');
        }

        return collect($response->json('labels', []))
            ->map(fn (array $folder) => [
                'id' => $folder['id'],
                'name' => $folder['name'],
                'unread' => $folder['messagesUnread'] ?? 0,
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    private function microsoftFolders(string $accessToken): array
    {
        $response = Http::withToken($accessToken)->get('https://graph.microsoft.com/v1.0/me/mailFolders?$select=id,displayName,unreadItemCount&$top=100');

        if (! $response->successful()) {
            throw new \RuntimeException('Microsoft-Ordner konnten nicht geladen werden.');
        }

        return collect($response->json('value', []))
            ->map(fn (array $folder) => [
                'id' => $folder['id'],
                'name' => $folder['displayName'],
                'unread' => $folder['unreadItemCount'] ?? 0,
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    private function manualFolders(EmailClientAccount $account): array
    {
        $mailbox = $this->manualMailbox($account, $account->imap_folder ?: 'INBOX');
        $root = $this->manualMailboxPath($account);
        $folders = imap_getmailboxes($mailbox->getImapStream(), $root, '*') ?: [];

        return collect($folders)->map(function (object $folder) use ($mailbox, $root): array {
            $name = imap_utf7_decode(str_replace($root, '', $folder->name));
            $status = imap_status($mailbox->getImapStream(), $folder->name, SA_UNSEEN);

            return ['id' => $name, 'name' => $name, 'unread' => $status->unseen ?? 0];
        })->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    public function manualMessages(EmailClientAccount $account, ?string $folderId = null): array
    {
        $folder = $folderId ?: $account->imap_folder ?: 'INBOX';
        $mailbox = $this->manualMailbox($account, $folder);

        return collect($mailbox->sortMails(SORTARRIVAL, true))->take(100)->map(fn (int $id) => [
            'id' => (string) $id,
            'thread_id' => null,
            'folder_id' => $folder,
        ])->all();
    }

    public function manualMime(EmailClientAccount $account, string $id, ?string $folderId = null): string
    {
        $mailbox = $this->manualMailbox($account, $folderId ?: $account->imap_folder ?: 'INBOX');
        $stream = $mailbox->getImapStream();

        return (string) imap_fetchheader($stream, (int) $id, FT_UID)
            ."\r\n"
            .(string) imap_body($stream, (int) $id, FT_UID | FT_PEEK);
    }

    private function manualMailbox(EmailClientAccount $account, string $folder): Mailbox
    {
        if (! $account->imap_host || ! $account->imap_username || ! $account->imap_password) {
            throw new \RuntimeException(__('email.imap_credentials_missing'));
        }

        return new Mailbox(
            $this->manualMailboxPath($account, imap_utf7_encode($folder)),
            $account->imap_username,
            $this->decryptIfPresent($account->imap_password),
            sys_get_temp_dir(),
        );
    }

    private function manualMailboxPath(EmailClientAccount $account, string $folder = ''): string
    {
        $encryption = match ($account->imap_encryption) {
            'ssl' => '/ssl',
            'tls' => '/tls',
            default => '',
        };

        return sprintf('{%s:%d/imap%s}%s', $account->imap_host, $account->imap_port ?: 993, $encryption, $folder);
    }

    private function sendManualMessage(EmailClientAccount $account, string $recipient, string $subject, string $body): void
    {
        if (! $account->smtp_host || ! $account->smtp_username || ! $account->smtp_password) {
            throw new \RuntimeException(__('email.smtp_credentials_missing'));
        }

        config(['mail.mailers.email-client' => [
            'transport' => 'smtp',
            'host' => $account->smtp_host,
            'port' => $account->smtp_port ?: 587,
            'username' => $account->smtp_username,
            'password' => $this->decryptIfPresent($account->smtp_password),
            'encryption' => $account->smtp_encryption === 'none' ? null : $account->smtp_encryption,
        ]]);
        Mail::purge('email-client');

        Mail::mailer('email-client')->raw($body, function ($message) use ($account, $recipient, $subject): void {
            $message->to($recipient)->subject($subject)->from(
                $account->smtp_from_address ?: $account->smtp_username,
                $account->smtp_from_name ?: $account->account_name,
            );
        });
    }
}
