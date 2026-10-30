<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller
{
    public function index()
    {
        $users = User::with('tenant')->latest()->get();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user)
    {
        $user->load('tenant');

        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $user->load('tenant');
        $tenants = Tenant::orderBy('company')->get();

        return view('admin.users.edit', compact('user', 'tenants'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'required|string|in:user,firmenadmin,superadmin',
            'tenant_id' => 'nullable|exists:tenants,id',
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->role = $data['role'];
        $user->tenant_id = $data['tenant_id'];

        if (!empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        return redirect()->route('admin.users.show', $user)->with('success', __('shared.user_updated'));
    }

    public function destroy(User $user)
    {
        abort_if($user->id === auth()->id(), 403, __('shared.cannot_delete_self'));

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', __('shared.user_deleted'));
    }
}
