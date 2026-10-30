<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    public function show()
    {
        return view('auth.register');
    }

    public function form()
    {
        return redirect()->route('register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'company' => 'required|string|max:255',
            'street' => 'required|string|max:255',
            'zip' => 'required|string|max:10',
            'city' => 'required|string|max:255',
            'country' => 'required|string|size:2',
            'phone' => 'required|string|max:50',
            'licensed_users' => 'required|integer|min:1|max:1000',
            'website' => 'nullable|prohibited',
        ]);

        $slug = Str::slug($data['company']);
        $domain = $slug . '.' . config('tenancy.tenant_domain');

        validator(['domain' => $domain], [
            'domain' => ['unique:tenants,domain'],
        ])->validate();

        $tenant = Tenant::create([
            'name' => $data['name'],
            'slug' => $slug,
            'domain' => $domain,
            'company' => $data['company'],
            'street' => $data['street'],
            'zip' => $data['zip'],
            'city' => $data['city'],
            'country' => $data['country'],
            'phone' => $data['phone'],
            'modules' => [],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'tenant_id' => $tenant->id,
            'role' => 'firmenadmin',
            'plan' => 'standard',
            'licensed_users' => $data['licensed_users'],
            'payment_status' => 'pending',
        ]);

        $tenant->update(['billing_user_id' => $user->id]);

        Auth::login($user);

        $scheme = $request->secure() ? 'https' : 'http';
        $tenantUrl = $scheme . '://' . $domain;

        return redirect($tenantUrl . '/payment');
    }
}
