<?php

namespace App\Http\Controllers\Email;

use App\Http\Controllers\Controller;

use App\Models\Email\EmailClientAccount;
use App\Models\Email\EmailClientMessage;
use App\Models\Email\EmailClientStorage;
use App\Services\Email\EmailClientAccountLimit;
use App\Services\Email\EmailClientMailboxService;
use App\Services\Email\EmailClientSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EmailClientController extends Controller
{
    public function index(Request $request, EmailClientMailboxService $mailbox, EmailClientSyncService $sync, EmailClientAccountLimit $accountLimit)
    {
        $accounts = EmailClientAccount::on('tenant')->orderBy('account_name')->get();
        $account = $accounts->firstWhere('id', $request->integer('account')) ?: $accounts->first();
        $folders = [];
        $mailboxError = null;

        if ($account) {
            try {
                $folders = $mailbox->folders($account);
            } catch (\Throwable $exception) {
                $mailboxError = $exception->getMessage();
            }
        }

        $storage = $account ? EmailClientStorage::on('tenant')->where('account_id', $account->id)->first() : null;
        $selectedFolder = $request->string('folder')->toString();
        $messages = EmailClientMessage::on('tenant')
            ->when($account, fn ($query) => $query->where('account_id', $account->id), fn ($query) => $query->whereRaw('1 = 0'))
            ->when($selectedFolder, fn ($query) => $query->where('folder_id', $selectedFolder))
            ->latest('received_at')
            ->limit(100)
            ->get();
        $limit = $account ? $sync->limitForCurrentTenant($account->id) : 0;
        $accountLimit = $accountLimit->forCurrentTenant();
        $accountCount = $accounts->count();

        return view('email.index', compact('accounts', 'account', 'folders', 'mailboxError', 'storage', 'messages', 'limit', 'selectedFolder', 'accountLimit', 'accountCount'));
    }

    public function sync(Request $request, EmailClientSyncService $sync): RedirectResponse
    {
        $account = EmailClientAccount::on('tenant')->find($request->integer('account'));
        if (! $account) {
            return back()->with('error', __('email.connect_first'));
        }

        try {
            $result = $sync->sync($account);
            $message = __('email.saved', ['count' => $result['saved']]);
            if ($result['quotaReached']) {
                $message .= ' '.__('email.storage_limit_reached');
            }

            return redirect()->route('email.index', ['account' => $account->id])->with('success', $message);
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function show(Request $request, int $message)
    {
        $message = EmailClientMessage::on('tenant')->where('account_id', $request->integer('account'))->findOrFail($message);
        abort_unless(Storage::disk('local')->exists($message->mime_path), 404);

        $mime = Storage::disk('local')->get($message->mime_path);
        $body = preg_split("/\r?\n\r?\n/", $mime, 2)[1] ?? '';
        $html = $this->htmlBody($mime);

        return view('email.show', compact('message', 'body', 'html'));
    }

    public function destroy(Request $request, int $message, EmailClientMailboxService $mailbox): RedirectResponse
    {
        $message = EmailClientMessage::on('tenant')->where('account_id', $request->integer('account'))->findOrFail($message);
        $account = EmailClientAccount::on('tenant')->findOrFail($message->account_id);
        $mailbox->trashMessage($account, $message->provider_message_id, $message->folder_id);
        Storage::disk('local')->delete($message->mime_path);
        EmailClientStorage::on('tenant')->where('account_id', $account->id)->decrement('used_bytes', $message->size_bytes);
        $message->delete();

        return redirect()->route('email.index', ['account' => $account->id, 'folder' => $message->folder_id])->with('success', __('email.deleted'));
    }

    public function send(Request $request, int $message, EmailClientMailboxService $mailbox): RedirectResponse
    {
        $message = EmailClientMessage::on('tenant')->where('account_id', $request->integer('account'))->findOrFail($message);
        $data = $request->validate(['action' => 'required|in:reply,forward', 'to' => 'required|email', 'body' => 'required|string']);
        $account = EmailClientAccount::on('tenant')->findOrFail($message->account_id);
        $prefix = $data['action'] === 'reply' ? 'Re: ' : 'Fwd: ';
        $mailbox->sendMessage($account, $data['to'], $prefix.$message->decoded_subject, $data['body']);

        return back()->with('success', __('email.sent'));
    }

    private function htmlBody(string $mime): ?string
    {
        if (! preg_match('/Content-Type:\s*text\/html[^\r\n]*(.*?)(?=\r?\n--[^\r\n]+|\z)/is', $mime, $part)) {
            return null;
        }

        [$headers, $body] = array_pad(preg_split("/\r?\n\r?\n/", $part[0], 2), 2, '');

        if (str_contains(strtolower($headers), 'content-transfer-encoding: base64')) {
            $body = base64_decode(preg_replace('/\s+/', '', $body), true) ?: '';
        } elseif (str_contains(strtolower($headers), 'content-transfer-encoding: quoted-printable')) {
            $body = quoted_printable_decode($body);
        }

        if (preg_match('/charset\s*=\s*["\']?([^"\';\s]+)/i', $headers, $charset)) {
            $sourceEncoding = $charset[1];

            if (in_array(strtolower($sourceEncoding), ['us-ascii', 'ascii'], true) && preg_match('/[\x80-\xFF]/', $body)) {
                $sourceEncoding = 'Windows-1252';
            }

            $body = mb_convert_encoding($body, 'UTF-8', $sourceEncoding);
        }

        $body = preg_replace('/<meta\b[^>]*charset[^>]*>/i', '', $body);
        $body = '<meta charset="UTF-8">'.$body;

        return trim($body) ?: null;
    }
}
