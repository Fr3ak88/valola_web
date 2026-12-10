<?php

namespace App\Http\Controllers\Customer\Auth;

use App\Models\Crm\Customer;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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

        $customer = Customer::where('email', $credentials['email'])->first();

        if (! $customer || ! Hash::check($credentials['password'], $customer->password)) {

            return back()->withErrors([
                'email' => __('shared.customer_invalid_credentials'),
            ])->onlyInput('email');
        }

        Auth::guard('customer')->login($customer, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->save();

        return redirect()->route('customer.dashboard');
    }
}
