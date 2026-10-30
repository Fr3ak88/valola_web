<?php

namespace App\Http\Controllers\Email;

use App\Http\Controllers\Controller;

use App\Models\Email\EmailClientAccount;
use App\Models\Email\EmailStorageAddOn;
use App\Services\Email\EmailClientAccountLimit;
use App\Traits\Encryptable;
use Illuminate\Http\Request;
use PhpImap\Mailbox;

class EmailClientSettingsController extends Controller
{
    use Encryptable;

    public function edit()
    {
        $accounts = EmailClientAccount::on('tenant')->orderBy('account_name')->get();
        $storageAddOns = EmailStorageAddOn::where('tenant_id', tenant('id'))->where('status', 'active')->get();

        return view('settings.email-client.edit', compact('accounts', 'storageAddOns'));
    }

    public function store(Request $request, EmailClientAccountLimit $limit)
    {
        if ($limit->reached()) {
            return back()->with('error', __('settings.account_limit_reached'));
        }

        return $this->save($request, new EmailClientAccount);
    }

    public function update(Request $request, int $account)
    {
        return $this->save($request, EmailClientAccount::on('tenant')->findOrFail($account));
    }

    private function save(Request $request, EmailClientAccount $account)
    {
        $data = $this->validatedData($request);

        foreach ([
            'imap_password',
            'smtp_password',
        ] as $secret) {
            if (blank($data[$secret] ?? null)) {
                unset($data[$secret]);
            } else {
                $data[$secret] = $this->encryptValue($data[$secret]);
            }
        }

        $account->fill($data + ['type' => 'manual']);
        $account->save();

        return back()->with('success', __('settings.email_client_saved'));
    }

    public function test(Request $request)
    {
        $data = $this->validatedData($request);
        $account = $request->integer('account_id') ? EmailClientAccount::on('tenant')->find($request->integer('account_id')) : null;
        $imapPassword = $data['imap_password'] ?: $this->decryptIfPresent($account?->imap_password);
        $smtpPassword = $data['smtp_password'] ?: $this->decryptIfPresent($account?->smtp_password);

        if (! $data['imap_host'] || ! $data['imap_username'] || ! $imapPassword || ! $data['smtp_host']) {
            return response()->json(['success' => false, 'message' => __('settings.test_required_fields')], 422);
        }

        try {
            $mailbox = new Mailbox(
                sprintf('{%s:%d/imap/%s}%s', $data['imap_host'], $data['imap_port'] ?: 993, $data['imap_encryption'] ?: 'ssl', $data['imap_folder'] ?: 'INBOX'),
                $data['imap_username'],
                $imapPassword,
                sys_get_temp_dir(),
            );
            $mailbox->checkMailbox();

            $target = ($data['smtp_encryption'] ?? 'tls') === 'ssl' ? 'ssl://' : 'tcp://';
            $socket = @stream_socket_client($target.$data['smtp_host'].':'.($data['smtp_port'] ?: 587), $errorNumber, $errorMessage, 10);
            if (! $socket) {
                throw new \RuntimeException($errorMessage ?: __('settings.smtp_unreachable'));
            }
            fclose($socket);

            return response()->json(['success' => true, 'message' => __('settings.connection_tested')]);
        } catch (\Throwable $exception) {
            return response()->json(['success' => false, 'message' => __('settings.connection_failed', ['error' => $exception->getMessage()])], 422);
        }
    }

    public function destroy(int $account)
    {
        EmailClientAccount::on('tenant')->where('type', 'manual')->findOrFail($account)->delete();

        return back()->with('success', __('settings.manual_account_deleted'));
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'account_name' => 'required|string|max:255',
            'imap_host' => 'nullable|string|max:255', 'imap_port' => 'nullable|integer|min:1|max:65535',
            'imap_username' => 'nullable|string|max:255', 'imap_password' => 'nullable|string|max:4096',
            'imap_encryption' => 'nullable|in:ssl,tls,none', 'imap_folder' => 'nullable|string|max:255',
            'smtp_host' => 'nullable|string|max:255', 'smtp_port' => 'nullable|integer|min:1|max:65535',
            'smtp_username' => 'nullable|string|max:255', 'smtp_password' => 'nullable|string|max:4096',
            'smtp_encryption' => 'nullable|in:ssl,tls,none', 'smtp_from_address' => 'nullable|email|max:255',
            'smtp_from_name' => 'nullable|string|max:255',
        ]);
    }
}
