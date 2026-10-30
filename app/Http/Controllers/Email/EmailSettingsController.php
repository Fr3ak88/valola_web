<?php

namespace App\Http\Controllers\Email;

use App\Http\Controllers\Controller;

use App\Traits\Encryptable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class EmailSettingsController extends Controller
{
    use Encryptable;

    public function edit()
    {
        $tenant = auth()->user()->tenant;

        $settings = [
            'smtp_host'         => $tenant->smtp_host ?? '',
            'smtp_port'         => $tenant->smtp_port ?? 587,
            'smtp_username'     => $tenant->smtp_username ?? '',
            'smtp_password'     => '',
            'smtp_encryption'   => $tenant->smtp_encryption ?? 'tls',
            'smtp_from_address' => $tenant->smtp_from_address ?? '',
            'smtp_from_name'    => $tenant->smtp_from_name ?? '',
        ];

        return view('settings.email.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'smtp_host'         => 'required|string',
            'smtp_port'         => 'required|integer',
            'smtp_username'     => 'nullable|string',
            'smtp_password'     => 'nullable|string',
            'smtp_encryption'   => 'required|in:tls,ssl,none',
            'smtp_from_address' => 'required|email',
            'smtp_from_name'    => 'required|string',
        ]);

        $tenant = auth()->user()->tenant;

        $data = $request->only([
            'smtp_host', 'smtp_port', 'smtp_username',
            'smtp_encryption', 'smtp_from_address', 'smtp_from_name',
        ]);

        if ($request->filled('smtp_password')) {
            $data['smtp_password'] = $this->encryptValue($request->smtp_password);
        }

        $tenant->update($data);

        return back()->with('success', __('settings.smtp_saved'));
    }

    public function test(Request $request)
    {
        $request->validate([
            'smtp_host'         => 'required|string',
            'smtp_port'         => 'required|integer',
            'smtp_username'     => 'nullable|string',
            'smtp_password'     => 'nullable|string',
            'smtp_encryption'   => 'required|in:tls,ssl,none',
            'smtp_from_address' => 'required|email',
            'smtp_from_name'    => 'required|string',
            'TEST_EMAIL'        => 'required|email',
        ]);

        $tenant = auth()->user()->tenant;

        $password = $request->filled('smtp_password')
            ? $request->smtp_password
            : $this->decryptIfPresent($tenant->smtp_password);

        $transport = $this->buildTransport(
            $request->smtp_host,
            $request->smtp_port,
            $request->smtp_username,
            $password,
            $request->smtp_encryption,
        );

        config([
            'mail.default'               => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host'     => $request->smtp_host,
            'mail.mailers.smtp.port'     => $request->smtp_port,
            'mail.mailers.smtp.username' => $request->smtp_username,
            'mail.mailers.smtp.password' => $password,
            'mail.mailers.smtp.encryption' => $request->smtp_encryption,
            'mail.from.address'          => $request->smtp_from_address,
            'mail.from.name'             => $request->smtp_from_name,
        ]);

        try {
            Mail::raw('Dies ist eine Test-E-Mail von Valola.', function ($message) use ($request) {
                $message->to($request->TEST_EMAIL)
                    ->subject('Test-E-Mail von Valola')
                    ->from($request->smtp_from_address, $request->smtp_from_name);
            });

            return response()->json([
                'success' => true,
                'message' => 'Test-E-Mail erfolgreich gesendet an ' . $request->TEST_EMAIL,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'E-Mail-Versand fehlgeschlagen: ' . $e->getMessage(),
            ]);
        }
    }

    public static function sendFromTenant($tenant, callable $callback)
    {
        if (!$tenant->smtp_host || !$tenant->smtp_from_address) {
            return false;
        }

        $crypt = new static;
        config([
            'mail.default'               => 'smtp',
            'mail.mailers.smtp.host'     => $tenant->smtp_host,
            'mail.mailers.smtp.port'     => $tenant->smtp_port,
            'mail.mailers.smtp.username' => $tenant->smtp_username,
            'mail.mailers.smtp.password' => $crypt->decryptIfPresent($tenant->smtp_password),
            'mail.mailers.smtp.encryption' => $tenant->smtp_encryption,
            'mail.from.address'          => $tenant->smtp_from_address,
            'mail.from.name'             => $tenant->smtp_from_name,
        ]);

        // A mailer may have been resolved before the tenant settings were applied.
        Mail::purge('smtp');

        return $callback(Mail::mailer('smtp'));
    }

    private function buildTransport(string $host, int $port, ?string $username, ?string $password, string $encryption)
    {
        return null;
    }
}
