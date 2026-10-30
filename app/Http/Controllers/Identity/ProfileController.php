<?php

declare(strict_types=1);

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = auth()->user();
        $user->load(['tenant', 'passkeys']);

        return view('settings.profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.$user->id,
            'current_password' => 'required_with:password',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        if (! empty($data['password'])) {
            if (! Hash::check($data['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'Das aktuelle Passwort ist nicht korrekt.']);
            }
            $user->password = $data['password'];
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->save();

        return redirect()->route('profile.edit')->with('success', 'Benutzerdaten aktualisiert.');
    }

    public function updateTenant(Request $request)
    {
        $user = auth()->user();

        if (! $user->tenant) {
            return back()->with('error', 'Keine Firma zugeordnet.');
        }

        $data = $request->validate([
            'company' => 'required|string|max:255',
            'street' => 'required|string|max:255',
            'zip' => 'required|string|max:10',
            'city' => 'required|string|max:255',
            'country' => 'required|string|size:2',
            'phone' => 'required|string|max:50',
            'ust_id' => 'nullable|string|max:50',
            'steuernummer' => 'nullable|string|max:50',
            'bank_name' => 'nullable|string|max:255',
            'iban' => 'nullable|string|max:50',
            'bic' => 'nullable|string|max:50',
        ]);

        if ($user->tenant->kleinunternehmer && blank($data['ust_id']) && blank($data['steuernummer'])) {
            return back()->withInput()->withErrors([
                'steuerdaten' => 'Für Kleinunternehmerrechnungen muss eine USt-IdNr. oder Steuernummer hinterlegt sein.',
            ]);
        }

        $user->tenant->update($data);

        return redirect()->route('profile.edit')->with('success', 'Adressdaten aktualisiert.');
    }
}
