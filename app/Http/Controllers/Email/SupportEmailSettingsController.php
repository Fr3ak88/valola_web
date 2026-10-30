<?php

namespace App\Http\Controllers\Email;

use App\Http\Controllers\Controller;
use App\Traits\Encryptable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use PhpImap\Mailbox;

class SupportEmailSettingsController extends Controller
{
    use Encryptable;

    public function edit()
    {
        $tenant = auth()->user()->tenant;

        return view('settings.support-email.edit', compact('tenant'));
    }

    public function update(Request $request)
    {
        $tenant = auth()->user()->tenant;

        $data = $request->validate([
            'imap_host' => 'nullable|string|max:255',
            'imap_port' => 'nullable|integer|min:1|max:65535',
            'imap_username' => 'nullable|string|max:255',
            'imap_password' => 'nullable|string|max:255',
            'imap_encryption' => 'nullable|string|in:ssl,tls,',
            'imap_folder' => 'nullable|string|max:255',
            'imap_active' => 'nullable|boolean',

            'support_smtp_host' => 'nullable|string|max:255',
            'support_smtp_port' => 'nullable|integer|min:1|max:65535',
            'support_smtp_username' => 'nullable|string|max:255',
            'support_smtp_password' => 'nullable|string|max:255',
            'support_smtp_encryption' => 'nullable|string|in:tls,ssl,none',
            'support_smtp_from_address' => 'nullable|email',
            'support_smtp_from_name' => 'nullable|string|max:255',
        ]);

        $data['imap_active'] = $request->boolean('imap_active');
        $data['imap_port'] = $data['imap_port'] ?? 993;
        $data['imap_folder'] = $data['imap_folder'] ?? 'INBOX';
        $data['imap_encryption'] = $data['imap_encryption'] ?? 'ssl';

        if (empty($data['imap_password'])) {
            unset($data['imap_password']);
        } else {
            $data['imap_password'] = $this->encryptValue($data['imap_password']);
        }

        $data['support_smtp_port'] = $data['support_smtp_port'] ?? 587;
        $data['support_smtp_encryption'] = $data['support_smtp_encryption'] ?? 'tls';

        if (empty($data['support_smtp_password'])) {
            unset($data['support_smtp_password']);
        } else {
            $data['support_smtp_password'] = $this->encryptValue($data['support_smtp_password']);
        }

        $tenant->update($data);

        return back()->with('success', __('settings.support_email_saved'));
    }

    public function testImap(Request $request)
    {
        $tenant = auth()->user()->tenant;

        if (empty($tenant->imap_host) || empty($tenant->imap_username) || empty($tenant->imap_password)) {
            return response()->json([
                'success' => false,
                'message' => __('settings.imap_save_first'),
            ]);
        }

        try {
            $imapPath = sprintf(
                '{%s:%d/imap/%s}%s',
                $tenant->imap_host,
                $tenant->imap_port ?? 993,
                $tenant->imap_encryption ?? 'ssl',
                $tenant->imap_folder ?? 'INBOX'
            );

            $mailbox = new Mailbox(
                $imapPath,
                $tenant->imap_username,
                $this->decryptIfPresent($tenant->imap_password),
                sys_get_temp_dir()
            );

            $mailIds = $mailbox->searchMailbox('ALL');
            $total = is_array($mailIds) ? count($mailIds) : 0;

            return response()->json([
                'success' => true,
                'message' => "Verbindung erfolgreich! {$total} E-Mails im Postfach.",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Verbindung fehlgeschlagen: '.$e->getMessage(),
            ]);
        }
    }

    public function fetchFromDate(Request $request)
    {
        $data = $request->validate([
            'from_date' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $tenant = auth()->user()->tenant;

        if (empty($tenant->imap_host) || empty($tenant->imap_username) || empty($tenant->imap_password)) {
            return $this->fetchFromDateResponse($request, false, __('settings.imap_save_first'));
        }

        try {
            $exitCode = Artisan::call('support:fetch-emails', [
                '--tenant' => $tenant->id,
                '--from' => $data['from_date'],
            ]);
            $output = Artisan::output();
        } catch (\Throwable $exception) {
            report($exception);

            return $this->fetchFromDateResponse($request, false, 'Der rückwirkende E-Mail-Abruf ist fehlgeschlagen.');
        }

        preg_match('/IMPORT_SUMMARY:(\d+):(\d+):(\d+):(\d+)/', $output, $matches);
        $found = (int) ($matches[1] ?? 0);
        $imported = (int) ($matches[2] ?? 0);
        $skipped = (int) ($matches[3] ?? 0);
        $failed = (int) ($matches[4] ?? 0);

        $message = "{$found} E-Mails gefunden, {$imported} Support-Tickets oder Antworten importiert.";
        if ($skipped) {
            $message .= " {$skipped} bereits importierte E-Mails übersprungen.";
        }
        if ($failed) {
            $message .= " {$failed} E-Mails konnten nicht verarbeitet werden.";
        }

        return $this->fetchFromDateResponse(
            $request,
            $exitCode === 0,
            $message,
        );
    }

    private function fetchFromDateResponse(Request $request, bool $success, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(compact('success', 'message'));
        }

        return back()->with($success ? 'success' : 'error', $message);
    }

    public function testSmtp(Request $request)
    {
        $request->validate([
            'TEST_EMAIL' => 'required|email',
        ]);

        $tenant = auth()->user()->tenant;

        if (empty($tenant->support_smtp_host) || empty($tenant->support_smtp_from_address)) {
            return response()->json([
                'success' => false,
                'message' => __('settings.smtp_save_first'),
            ]);
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $tenant->support_smtp_host,
            'mail.mailers.smtp.port' => $tenant->support_smtp_port,
            'mail.mailers.smtp.username' => $tenant->support_smtp_username,
            'mail.mailers.smtp.password' => $this->decryptIfPresent($tenant->support_smtp_password),
            'mail.mailers.smtp.encryption' => $tenant->support_smtp_encryption,
            'mail.from.address' => $tenant->support_smtp_from_address,
            'mail.from.name' => $tenant->support_smtp_from_name,
        ]);

        try {
            Mail::raw('Dies ist eine Test-E-Mail vom Support-System.', function ($message) use ($tenant, $request) {
                $message->to($request->TEST_EMAIL)
                    ->subject('Test-E-Mail Support')
                    ->from($tenant->support_smtp_from_address, $tenant->support_smtp_from_name);
            });

            return response()->json([
                'success' => true,
                'message' => 'Test-E-Mail erfolgreich gesendet an '.$request->TEST_EMAIL,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'E-Mail-Versand fehlgeschlagen: '.$e->getMessage(),
            ]);
        }
    }
}
