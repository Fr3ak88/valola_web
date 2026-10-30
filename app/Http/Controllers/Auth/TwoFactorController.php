<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor) {}

    public function setup(Request $request)
    {
        $user = $request->user();

        if (filled($user->two_factor_secret)) {
            return redirect()->route('two-factor.challenge');
        }

        $secret = $request->session()->get('two_factor_setup_secret');

        if (! $secret) {
            $secret = $this->twoFactor->generateSecret();
            $request->session()->put('two_factor_setup_secret', $secret);
        }

        return view('auth.two-factor-setup', [
            'secret' => $secret,
            'qrCode' => $this->twoFactor->qrCodeDataUri($this->twoFactor->provisioningUri($user->email, $secret)),
        ]);
    }

    public function confirmSetup(Request $request)
    {
        $request->validate(['code' => ['required', 'string']]);

        $secret = $request->session()->get('two_factor_setup_secret');

        if (! $secret || ! $this->twoFactor->verify($secret, $request->input('code'))) {
            return back()->withErrors(['code' => __('shared.invalid_code')]);
        }

        $recoveryCodes = $this->twoFactor->generateRecoveryCodes();
        $request->user()->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recoveryCodes,
        ])->save();

        $request->session()->forget('two_factor_setup_secret');
        $request->session()->put('two_factor_pending_recovery_codes', $recoveryCodes);

        return redirect()->route('two-factor.recovery-codes');
    }

    public function recoveryCodes(Request $request)
    {
        $codes = $request->session()->get('two_factor_pending_recovery_codes');
        abort_unless($codes, 404);

        return view('auth.two-factor-recovery-codes', compact('codes'));
    }

    public function acknowledgeRecoveryCodes(Request $request)
    {
        abort_unless($request->session()->has('two_factor_pending_recovery_codes'), 404);

        $request->session()->forget('two_factor_pending_recovery_codes');
        $request->session()->put('two_factor_verified', true);

        return redirect()->intended(route('dashboard'));
    }

    public function challenge(Request $request)
    {
        return view('auth.two-factor-challenge', [
            'hasPasskeys' => $request->user()->hasPasskeysEnabled(),
        ]);
    }

    public function verifyChallenge(Request $request)
    {
        $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();
        $code = strtoupper(str_replace([' ', '-'], '', $request->input('code')));
        $recoveryCodes = $user->two_factor_recovery_codes ?? [];

        if (in_array($code, $recoveryCodes, true)) {
            $user->forceFill([
                'two_factor_recovery_codes' => array_values(array_diff($recoveryCodes, [$code])),
            ])->save();
        } elseif (! $this->twoFactor->verify($user->two_factor_secret, $code)) {
            return back()->withErrors(['code' => __('shared.invalid_code')]);
        }

        $request->session()->put('two_factor_verified', true);

        return redirect()->intended(route('dashboard'));
    }
}
