<?php

namespace App\Integrations\Jtl\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Integrations\Jtl\Services\JtlWawiApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class JtlSettingsController extends Controller
{
    public function show()
    {
        $tenant = auth()->user()->tenant;
        $isAdmin = in_array(auth()->user()->role, ['firmenadmin', 'superadmin']);

        $jtl = new JtlWawiApiService($tenant);
        $jtlConfigured = $jtl->isConfigured();
        $jtlAuthenticated = $jtl->isAuthenticated();
        $jtlMode = $jtl->getMode();

        return view('settings.jtl-settings', compact('tenant', 'jtlConfigured', 'jtlAuthenticated', 'jtlMode', 'isAdmin'));
    }

    public function saveDb(Request $request)
    {
        $request->validate([
            'jtl_host'     => 'required|string',
            'jtl_port'     => 'required|string',
            'jtl_database' => 'required|string',
            'jtl_username' => 'required|string',
            'jtl_password' => 'nullable|string',
        ]);

        $tenant = auth()->user()->tenant;

        $tenant->jtl_host     = $request->jtl_host;
        $tenant->jtl_port     = $request->jtl_port;
        $tenant->jtl_database = $request->jtl_database;
        $tenant->jtl_username = $request->jtl_username;

        if ($request->filled('jtl_password')) {
            $tenant->jtl_password = Crypt::encryptString($request->jtl_password);
        }

        $tenant->save();

        return redirect()->route('jtl.settings')->with('success', 'Datenbank-Verbindung gespeichert.');
    }

    public function testDb(Request $request)
    {
        $request->validate([
            'jtl_host'     => 'required|string',
            'jtl_port'     => 'required|string',
            'jtl_database' => 'required|string',
            'jtl_username' => 'required|string',
            'jtl_password' => 'nullable|string',
        ]);

        $tenant = auth()->user()->tenant;
        $password = $request->jtl_password;

        if (blank($password) && $tenant->jtl_password) {
            $password = Crypt::decryptString($tenant->jtl_password);
        }

        config([
            'database.connections.jtl_test.driver'                  => 'sqlsrv',
            'database.connections.jtl_test.host'                    => $request->jtl_host,
            'database.connections.jtl_test.port'                    => $request->jtl_port,
            'database.connections.jtl_test.database'                => $request->jtl_database,
            'database.connections.jtl_test.username'                => $request->jtl_username,
            'database.connections.jtl_test.password'                => $password,
            'database.connections.jtl_test.charset'                 => 'utf8',
            'database.connections.jtl_test.prefix'                  => '',
            'database.connections.jtl_test.encrypt'                 => 'no',
            'database.connections.jtl_test.trust_server_certificate' => 'true',
        ]);

        try {
            DB::connection('jtl_test')->getPdo();
            return response()->json([
                'success' => true,
                'message' => 'Datenbank-Verbindung erfolgreich!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Verbindung fehlgeschlagen: ' . $e->getMessage(),
            ]);
        }
    }

    public function saveApiKey(Request $request)
    {
        $request->validate([
            'jtl_api_host' => 'nullable|string|url',
            'jtl_api_tenant' => 'nullable|string|max:100|regex:/^[A-Za-z0-9_-]+$/',
            'jtl_api_key'  => 'nullable|string',
            'jtl_tenant_id' => 'nullable|string',
        ]);

        $tenant = auth()->user()->tenant;

        $tenant->update([
            'jtl_api_host'  => $request->jtl_api_host ?: null,
            'jtl_api_tenant' => $request->jtl_api_tenant ?: null,
            'jtl_api_key'   => $request->jtl_api_key ?: null,
            'jtl_tenant_id' => $request->jtl_tenant_id ?: null,
        ]);

        return redirect()->route('jtl.settings')->with('success', 'API-Einstellungen gespeichert.');
    }

    public function register(Request $request)
    {
        $request->validate([
            'jtl_api_host' => 'required|string',
            'jtl_api_tenant' => 'required|string|max:100|regex:/^[A-Za-z0-9_-]+$/',
        ]);

        $tenant = auth()->user()->tenant;
        $tenant->update([
            'jtl_api_host' => $request->jtl_api_host,
            'jtl_api_tenant' => $request->jtl_api_tenant,
        ]);

        $jtl = new JtlWawiApiService($tenant->fresh());

        try {
            $result = $jtl->registerApp($request->jtl_api_host, $request->jtl_api_tenant);

            return response()->json([
                'success' => true,
                'registrationId' => $result['registrationId'],
                'message' => 'Registrierungsanfrage gesendet! Bestätige die Registrierung in der JTL-Wawi (Admin → App Registration).',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registrierung fehlgeschlagen: ' . $e->getMessage(),
            ]);
        }
    }

    public function confirmKey(Request $request)
    {
        $request->validate([
            'jtl_api_host'    => 'required|string',
            'jtl_api_tenant'  => 'required|string|max:100|regex:/^[A-Za-z0-9_-]+$/',
            'registration_id' => 'required|string',
        ]);

        $tenant = auth()->user()->tenant;
        $jtl = new JtlWawiApiService($tenant);

        try {
            $apiKey = $jtl->confirmRegistration($request->jtl_api_host, $request->jtl_api_tenant, $request->registration_id);

            return response()->json([
                'success' => true,
                'message' => 'API-Key erfolgreich abgerufen und gespeichert!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'API-Key Abruf fehlgeschlagen: ' . $e->getMessage(),
            ]);
        }
    }

    public function testApiKey(Request $request)
    {
        $tenant = auth()->user()->tenant;

        if (!$tenant->jtl_api_key && !$tenant->jtl_api_host) {
            return response()->json([
                'success' => false,
                'message' => 'API-Key oder Host müssen zuerst gespeichert werden.',
            ]);
        }

        try {
            $jtl = new JtlWawiApiService($tenant);
            $data = $jtl->queryItems(1, 1);
            return response()->json([
                'success' => true,
                'message' => 'API Verbindung erfolgreich! (' . ($data['totalItems'] ?? 0) . ' Artikel gefunden)',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'API Verbindung fehlgeschlagen: ' . $e->getMessage(),
            ]);
        }
    }

    public function saveCloud(Request $request)
    {
        $request->validate([
            'jtl_client_id'       => 'required|string',
            'jtl_client_secret'   => 'required|string',
            'jtl_cloud_tenant_id' => 'required|string',
        ]);

        $tenant = auth()->user()->tenant;

        $tenant->jtl_cloud_client_id     = $request->jtl_client_id;
        $tenant->jtl_cloud_client_secret = Crypt::encryptString($request->jtl_client_secret);
        $tenant->jtl_cloud_tenant_id     = $request->jtl_cloud_tenant_id;
        $tenant->save();

        $jtl = new JtlWawiApiService($tenant->fresh());

        try {
            $jtl->exchangeCloudCredentialsForToken();
            return redirect()->route('jtl.settings')->with('success', 'Cloud API gespeichert und authentifiziert.');
        } catch (\Exception $e) {
            return redirect()->route('jtl.settings')->with('error', 'Cloud Auth fehlgeschlagen: ' . $e->getMessage());
        }
    }

    public function testCloud(Request $request)
    {
        $tenant = auth()->user()->tenant;

        if (!$tenant->jtl_cloud_client_id || !$tenant->jtl_cloud_tenant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Cloud Client ID und Tenant-ID müssen zuerst gespeichert werden.',
            ]);
        }

        try {
            $jtl = new JtlWawiApiService($tenant);
            $data = $jtl->queryItems(1, 1);
            return response()->json([
                'success' => true,
                'message' => 'Cloud API Verbindung erfolgreich! (' . ($data['totalItems'] ?? 0) . ' Artikel gefunden)',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Cloud API Verbindung fehlgeschlagen: ' . $e->getMessage(),
            ]);
        }
    }
}
