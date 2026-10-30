<?php

namespace App\Http\Controllers\Customer\Auth;

use App\Models\Crm\Customer;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Throwable;

class CentralLoginController extends Controller
{
    public function show()
    {
        return view('customer.auth.login', ['centralLogin' => true]);
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $tenant = null;
        $customer = null;

        // Customer records are stored per tenant, so resolve the matching tenant first.
        foreach (Tenant::whereNotNull('domain')->get() as $candidate) {
            try {
                tenancy()->initialize($candidate);
                $customer = Customer::where('email', $credentials['email'])->first();

                if ($customer && Hash::check($credentials['password'], $customer->password)) {
                    $tenant = $candidate;
                    break;
                }
            } catch (Throwable) {
                continue;
            }
        }

        if (! $tenant || ! $customer) {
            tenancy()->end();

            return back()->withErrors([
                'email' => __('shared.customer_invalid_credentials'),
            ])->onlyInput('email');
        }

        Auth::guard('customer')->login($customer, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->save();

        $domain = $tenant->domain;
        if (! str_contains($domain, '.')) {
            $domain .= '.' . parse_url(config('app.url'), PHP_URL_HOST);
        }

        return redirect()->away($request->getScheme() . '://' . $domain . '/customer/dashboard');
    }
}
