<?php

namespace App\Http\Controllers\Customer\Auth;

use App\Http\Controllers\Controller;
use App\Models\Crm\Customer;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    public function show()
    {
        return view('customer.auth.register');
    }

    public function store(Request $request)
    {
        $tenant = $this->tenantForRequest($request);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('customers', 'email')->where('tenant_id', $tenant->id),
            ],
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:50',
            'company' => 'nullable|string|max:255',
            'street' => 'nullable|string|max:255',
            'zip' => 'nullable|string|max:10',
            'city' => 'nullable|string|max:255',
            'country' => 'nullable|string|size:2',
        ]);

        $data['password'] = Hash::make($data['password']);
        $data['tenant_id'] = $tenant->id;

        $customer = Customer::create($data);

        // Ensure customer is saved and reload
        $customer->refresh();

        // Login customer
        Auth::guard('customer')->login($customer, true);
        $request->session()->regenerate();
        $request->session()->save();

        return redirect()->route('customer.dashboard');
    }

    private function tenantForRequest(Request $request): Tenant
    {
        $host = $request->getHost();
        $tenantIdentifier = explode('.', $host)[0];

        return Tenant::where('domain', $host)
            ->orWhere('domain', $tenantIdentifier)
            ->orWhere('slug', $tenantIdentifier)
            ->firstOrFail();
    }
}
