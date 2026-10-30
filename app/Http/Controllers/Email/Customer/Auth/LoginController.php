<?php

namespace App\Http\Controllers\Customer\Auth;

use App\Models\Crm\Customer;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function show()
    {
        return view('customer.auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $customer = Customer::where('email', $credentials['email'])->first();
        if ($customer?->hasValidInvitation()) {
            return back()->withErrors([
                'email' => __('shared.customer_activation_required'),
            ])->onlyInput('email');
        }

        if (Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $request->session()->save();

            return redirect()->route('customer.dashboard');
        }

        return back()->withErrors([
            'email' => __('shared.customer_invalid_credentials'),
        ])->onlyInput('email');
    }

    public function destroy(Request $request)
    {
        Auth::guard('customer')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.login');
    }
}
