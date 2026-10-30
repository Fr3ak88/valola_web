<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class FirmenadminController extends Controller
{
    private const SUPERADMIN_MODULES = ['email'];

    public function index()
    {
        $users = User::where('tenant_id', auth()->user()->tenant_id)
            ->where('id', '!=', auth()->id())
            ->latest()
            ->get();

        return view('firmenadmin.users.index', compact('users'));
    }

    public function create()
    {
        $modules = $this->availableModules();

        return view('firmenadmin.users.create', compact('modules'));
    }

    public function editModules()
    {
        $tenant = auth()->user()->tenant;
        $modules = $this->moduleDetails();

        return view('firmenadmin.modules.edit', compact('tenant', 'modules'));
    }

    public function updateModules(Request $request)
    {
        $availableModules = $this->moduleDetails();
        $data = $request->validate([
            'modules' => 'nullable|array',
            'modules.*' => 'string|in:' . implode(',', array_keys($availableModules)),
        ]);

        $tenant = auth()->user()->tenant;
        $superadminModules = array_values(array_intersect(
            $tenant->modules ?? [],
            self::SUPERADMIN_MODULES,
        ));

        $tenant->update(['modules' => array_values(array_merge($data['modules'] ?? [], $superadminModules))]);

        return redirect()->route('firmenadmin.modules.edit')->with('success', __('team.modules_updated'));
    }

    public function store(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,NULL,id,tenant_id,' . $tenantId,
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|string|in:user,firmenadmin',
            'modules' => 'nullable|array',
            'modules.*' => 'string|in:' . implode(',', array_keys($this->availableModules())),
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'tenant_id' => auth()->user()->tenant_id,
            'role' => $data['role'],
            'modules' => $data['modules'] ?? [],
        ]);

        return redirect()->route('firmenadmin.users.index')->with('success', __('team.user_created'));
    }

    public function edit(User $user)
    {
        if ($user->tenant_id !== auth()->user()->tenant_id) {
            abort(403);
        }

        $modules = $this->availableModules();

        return view('firmenadmin.users.edit', compact('user', 'modules'));
    }

    public function update(Request $request, User $user)
    {
        if ($user->tenant_id !== auth()->user()->tenant_id) {
            abort(403);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id . ',id,tenant_id,' . $user->tenant_id,
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'required|string|in:user,firmenadmin',
            'modules' => 'nullable|array',
            'modules.*' => 'string|in:' . implode(',', array_keys($this->availableModules())),
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->role = $data['role'];
        $user->modules = $data['modules'] ?? [];

        if (!empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        return redirect()->route('firmenadmin.users.index')->with('success', __('team.user_updated'));
    }

    public function destroy(User $user)
    {
        if ($user->tenant_id !== auth()->user()->tenant_id) {
            abort(403);
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', __('team.self_delete_denied'));
        }

        $user->delete();

        return redirect()->route('firmenadmin.users.index')->with('success', __('team.user_deleted'));
    }

    private function availableModules(): array
    {
        $enabledModules = auth()->user()->tenant->modules ?? [];

        if (in_array('maintenance', $enabledModules, true)) {
            $enabledModules[] = 'field_service';
        }

        return array_intersect_key(User::MODULES, array_flip($enabledModules));
    }

    private function moduleDetails(): array
    {
        $modules = [
            'customers' => ['label' => __('team.customers'), 'icon' => 'users', 'description' => __('crm.customer_data')],
            'products' => ['label' => __('team.products'), 'icon' => 'tag', 'description' => __('catalog.products')],
            'offers' => ['label' => 'Angebote', 'icon' => 'file-check-2', 'description' => 'Erstelle Angebote, versende sie per Secret-Link und verfolge verbindliche Annahmen.'],
            'invoices' => ['label' => 'Rechnungen und Aufträge', 'icon' => 'file-text', 'description' => 'Erstelle Rechnungen und verwalte wiederkehrende Aufträge.'],
            'support' => ['label' => __('team.support'), 'icon' => 'headphones', 'description' => __('support.tickets')],
            'documents' => ['label' => 'Dokumentenmanagement', 'icon' => 'folder-open', 'description' => 'Speichere und verwalte Dokumente sicher im getrennten Mandanten-Speicher.'],
            'otl' => ['label' => 'OneTimeLink', 'icon' => 'key-round', 'description' => 'Teile Passwörter und vertrauliche Zugangsdaten verschlüsselt über einmalig nutzbare Links.'],
            'email' => ['label' => 'eMail Client', 'icon' => 'mail', 'description' => 'Verbinde und bearbeite deine E-Mail-Postfächer direkt in Valola.'],
            'import_export' => ['label' => 'Import/Export', 'icon' => 'arrow-left-right', 'description' => 'Importiere Stammdaten und Aufträge oder exportiere Geschäftsdaten.'],
            'projectplannung' => ['label' => 'Projektplanung', 'icon' => 'folder-kanban', 'description' => 'Plane Projekte, setze Prioritäten und behalte Termine im Blick.'],
            'time_tracking' => ['label' => __('team.time_tracking'), 'icon' => 'clock-3', 'description' => __('time.subtitle')],
            'maintenance' => ['label' => 'Wartung', 'icon' => 'wrench', 'description' => 'Verwalte Anlagen sowie präventive und korrektive Wartungsaufträge.'],
        ];

        return array_diff_key($modules, array_flip(self::SUPERADMIN_MODULES));
    }
}
