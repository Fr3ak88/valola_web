<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Traits\Encryptable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminTenantController extends Controller
{
    use Encryptable;
    public function index()
    {
        $tenants = Tenant::with(['billingUser'])->withCount('users')->latest()->get();

        return view('admin.tenants.index', compact('tenants'));
    }

    public function create()
    {
        return view('admin.tenants.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'company' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'street' => 'required|string|max:255',
            'zip' => 'required|string|max:10',
            'city' => 'required|string|max:255',
            'country' => 'required|string|size:2',
            'phone' => 'required|string|max:50',
            'plan' => 'required|string|in:free,standard',
            'licensed_users' => 'required|integer|min:1|max:1000',
            'modules' => 'nullable|array',
            'modules.*' => 'string|in:customers,products,support,email,offers,invoices,projectplannung,time_tracking,maintenance,documents,otl',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $userData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => User::ROLE_FIRMENADMIN,
            'plan' => $data['plan'],
            'licensed_users' => $data['licensed_users'],
            'payment_status' => $data['plan'] === 'free' ? 'free' : 'pending',
        ];

        unset($data['email'], $data['password'], $data['plan'], $data['licensed_users']);
        $data['slug'] = Str::slug($data['company']);
        $data['domain'] = $data['slug'] . '.' . config('tenancy.tenant_domain');
        validator(['domain' => $data['domain']], [
            'domain' => ['unique:tenants,domain'],
        ])->validate();
        $data['modules'] = $data['modules'] ?? ['customers', 'products', 'support', 'email', 'offers', 'invoices', 'projectplannung', 'time_tracking', 'maintenance', 'documents', 'otl'];

        $tenant = Tenant::create($data);
        $billingUser = $tenant->users()->create($userData);
        $tenant->update(['billing_user_id' => $billingUser->id]);

        return redirect()->route('admin.tenants.show', $tenant)->with('success', __('shared.company_created'));
    }

    public function show(Tenant $tenant)
    {
        $tenant->load(['users', 'billingUser']);

        return view('admin.tenants.show', compact('tenant'));
    }

    public function edit(Tenant $tenant)
    {
        $tenant->load('billingUser');

        return view('admin.tenants.edit', compact('tenant'));
    }

    public function update(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'company' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'street' => 'required|string|max:255',
            'zip' => 'required|string|max:10',
            'city' => 'required|string|max:255',
            'country' => 'required|string|size:2',
            'phone' => 'required|string|max:50',
            'plan' => 'required|string|in:free,standard',
            'licensed_users' => 'required|integer|min:1|max:1000',
            'modules' => 'nullable|array',
            'modules.*' => 'string|in:customers,products,support,email,offers,invoices,projectplannung,time_tracking,maintenance,documents,otl',
            'imap_host' => 'nullable|string|max:255',
            'imap_port' => 'nullable|integer|min:1|max:65535',
            'imap_username' => 'nullable|string|max:255',
            'imap_password' => 'nullable|string|max:255',
            'imap_encryption' => 'nullable|string|in:ssl,tls,',
            'imap_folder' => 'nullable|string|max:255',
            'imap_active' => 'nullable|boolean',
        ]);

        $data['slug'] = Str::slug($data['company']);
        $data['domain'] = $data['slug'] . '.' . config('tenancy.tenant_domain');
        validator(['domain' => $data['domain']], [
            'domain' => ['unique:tenants,domain,' . $tenant->id],
        ])->validate();
        $data['modules'] = $data['modules'] ?? [];
        $data['imap_active'] = $request->boolean('imap_active');
        $data['imap_port'] = $data['imap_port'] ?? 993;
        $data['imap_folder'] = $data['imap_folder'] ?? 'INBOX';
        $data['imap_encryption'] = $data['imap_encryption'] ?? 'ssl';

        if (empty($data['imap_password'])) {
            unset($data['imap_password']);
        } else {
            $data['imap_password'] = $this->encryptValue($data['imap_password']);
        }

        $plan = $data['plan'];
        $licensedUsers = $data['licensed_users'];
        unset($data['plan'], $data['licensed_users']);
        $tenant->update($data);
        $billingUser = $tenant->billingUser;
        $billingUser->update([
            'plan' => $plan,
            'licensed_users' => $licensedUsers,
            'payment_status' => $plan === 'free'
                ? 'free'
                : ($billingUser->plan === 'free' ? 'pending' : $billingUser->payment_status),
        ]);

        return redirect()->route('admin.tenants.show', $tenant)->with('success', __('shared.company_updated'));
    }

    public function destroy(Tenant $tenant)
    {
        User::where('tenant_id', $tenant->id)->delete();
        $tenant->delete();

        return redirect()->route('admin.tenants.index')->with('success', __('shared.company_deleted'));
    }

    public function modules(Tenant $tenant)
    {
        $available = [
            'customers'     => 'Kundenverwaltung',
            'products'      => 'Produkte',
            'support'       => 'Support-System',
            'email'         => 'eMail Client',
            'offers'        => 'Angebotsverwaltung',
            'invoices'      => 'Rechnungsverwaltung',
            'projectplannung' => 'Projektplanung',
            'time_tracking' => 'Zeiterfassung',
            'maintenance' => 'Wartung',
            'documents' => 'Dokumentenmanagement',
            'otl' => 'OneTimeLink',
        ];

        return view('admin.tenants.modules', compact('tenant', 'available'));
    }

    public function updateModules(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'modules' => 'nullable|array',
            'modules.*' => 'string|in:customers,products,support,email,offers,invoices,projectplannung,time_tracking,maintenance,documents,otl',
        ]);

        $tenant->modules = array_values($data['modules'] ?? []);
        $tenant->save();

        return redirect()->route('admin.tenants.modules', $tenant)->with('success', __('shared.modules_updated'));
    }
}
