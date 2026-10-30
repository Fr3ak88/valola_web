<?php

namespace App\Integrations\Jtl\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class JtlConnectionController extends Controller
{
    public function show()
    {
        $tenant = auth()->user()->tenant;
        return view('settings.jtl-connect', compact('tenant'));
    }

    public function update(Request $request)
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

        return redirect()->route('jtl-connect.show')->with('success', 'JTL-Wawi Verbindung gespeichert.');
    }

    public function test(Request $request)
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
            'database.connections.jtl_test.driver'                => 'sqlsrv',
            'database.connections.jtl_test.host'                  => $request->jtl_host,
            'database.connections.jtl_test.port'                  => $request->jtl_port,
            'database.connections.jtl_test.database'              => $request->jtl_database,
            'database.connections.jtl_test.username'              => $request->jtl_username,
            'database.connections.jtl_test.password'              => $password,
            'database.connections.jtl_test.charset'               => 'utf8',
            'database.connections.jtl_test.prefix'                => '',
            'database.connections.jtl_test.encrypt'               => 'no',
            'database.connections.jtl_test.trust_server_certificate' => 'true',
        ]);

        try {
            DB::connection('jtl_test')->getPdo();

            return response()->json([
                'success' => true,
                'message' => 'Verbindung erfolgreich! Der SQL Server antwortet ordnungsgemäß.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Verbindung fehlgeschlagen: ' . $e->getMessage(),
            ]);
        }
    }
}
