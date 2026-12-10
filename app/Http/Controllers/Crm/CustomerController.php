<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;

use App\Models\Crm\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = Customer::withoutGlobalScope('tenant')
            ->latest()
            ->get();

        return view('customers.index', compact('customers'));
    }

    public function show(int $customer)
    {
        $customer = $this->customer($customer);

        return view('customers.show', compact('customer'));
    }

    public function create()
    {
        return view('customers.create', ['tenants' => null]);
    }

    public function store(Request $request)
    {
        $tenant = $request->user()->tenant;

        $validated = $request->validate([
            'kundennummer' => 'nullable|string|max:50|unique:customers,customer_number,NULL,id,tenant_id,' . $tenant->id,
            'name' => 'nullable|string|max:255',
            'email' => 'required|email|max:255|unique:customers,email,NULL,id,tenant_id,' . $tenant->id,
            'password' => 'nullable|string|min:8|confirmed',
            'phone' => 'nullable|string|max:50',
            'company' => 'nullable|string|max:255',
            'street' => 'nullable|string|max:255',
            'zip' => 'nullable|string|max:10',
            'city' => 'nullable|string|max:255',
            'country' => 'nullable|string|size:2',
            'send_invite' => 'nullable|boolean',
        ]);

        $validated['tenant_id'] = $tenant->id;

        if (empty($validated['kundennummer'])) {
            $validated['kundennummer'] = Customer::generateNextKundennummer($tenant->id);
        }
        
        // Prüfen ob Einladung gesendet werden soll
        $sendInvite = $request->boolean('send_invite') || empty($validated['password']);
        
        if ($sendInvite) {
            $validated['password'] = bcrypt(Str::random(16)); // Temporäres Passwort
        } else {
            $validated['password'] = bcrypt($validated['password']);
        }

        $customer = Customer::create($validated);

        if ($sendInvite) {
            $customer->sendInvitation();
            // TODO: E-Mail versenden
        }

        return redirect()->route('customers.index')->with('success', __('crm.customer_created') . ($sendInvite ? __('crm.and_invitation_sent') : ''));
    }

    public function edit(int $customer)
    {
        $customer = $this->customer($customer);

        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, int $customer)
    {
        $customer = $this->customer($customer);

        $validated = $request->validate([
            'kundennummer' => 'nullable|string|max:50|unique:customers,customer_number,' . $customer->id . ',id,tenant_id,' . $customer->tenant_id,
            'name' => 'nullable|string|max:255',
            'email' => 'sometimes|required|email|max:255|unique:customers,email,' . $customer->id . ',id,tenant_id,' . $customer->tenant_id,
            'phone' => 'nullable|string|max:50',
            'company' => 'nullable|string|max:255',
            'street' => 'nullable|string|max:255',
            'zip' => 'nullable|string|max:10',
            'city' => 'nullable|string|max:255',
            'country' => 'nullable|string|size:2',
        ]);

        $customer->update($validated);

        return back()->with('success', __('crm.customer_updated'));
    }

    public function resendInvitation(int $customer)
    {
        $customer = $this->customer($customer);
        $wasActivated = $customer->invite_accepted;

        $customer->sendInvitation();

        return back()->with('success', $wasActivated
            ? __('crm.password_reset_sent')
            : __('crm.invitation_sent'));
    }

    public function destroy(int $customer)
    {
        $customer = $this->customer($customer);

        $customer->delete();

        return redirect()->route('customers.index')->with('success', __('crm.customer_deleted'));
    }

    private function customer(int $customerId): Customer
    {
        $customer = Customer::withoutGlobalScope('tenant')->findOrFail($customerId);
        $user = auth()->user();
        $tenantId = $user->tenant_id;

        abort_if(
            ! $user->isSuperadmin() && filled($customer->tenant_id) && $customer->tenant_id !== $tenantId,
            403
        );

        return $customer;
    }
}
