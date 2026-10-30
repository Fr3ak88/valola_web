<?php

namespace App\Http\Controllers\Customer\Auth;

use App\Http\Controllers\Controller;
use App\Models\Crm\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class InviteController extends Controller
{
    public function show(string $token)
    {
        $customer = Customer::where('invite_token', $token)->first();

        if (! $customer || ! $customer->hasValidInvitation()) {
            Log::warning('Customer invitation rejected.', [
                'host' => $request->getHost(),
                'token_hash' => hash('sha256', $token),
                'customer_found' => $customer !== null,
                'invite_accepted' => $customer?->invite_accepted,
                'invite_expires_at' => $customer?->invite_expires_at?->toIso8601String(),
            ]);

            abort(404, __('shared.invalid_invitation'));
        }

        return view('customer.auth.invite', compact('customer'));
    }

    public function accept(Request $request, string $token)
    {
        $customer = Customer::where('invite_token', $token)->first();

        if (! $customer || ! $customer->hasValidInvitation()) {
            Log::warning('Customer invitation rejected.', [
                'host' => $request->getHost(),
                'token_hash' => hash('sha256', $token),
                'customer_found' => $customer !== null,
                'invite_accepted' => $customer?->invite_accepted,
                'invite_expires_at' => $customer?->invite_expires_at?->toIso8601String(),
            ]);

            abort(404, __('shared.invalid_invitation'));
        }

        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $customer->acceptInvitation($request->password);

        Auth::guard('customer')->login($customer, true);
        $request->session()->regenerate();

        return redirect()->route('customer.dashboard')->with('success', __('shared.customer_activated'));
    }
}
