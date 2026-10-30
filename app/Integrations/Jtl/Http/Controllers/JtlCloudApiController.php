<?php

namespace App\Integrations\Jtl\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class JtlCloudApiController extends Controller
{
    public function show()
    {
        $tenant = auth()->user()->tenant;
        return view('settings.jtl-cloud', compact('tenant'));
    }

    public function configure(Request $request)
    {
        $request->validate([
            'jtl_client_id'     => 'required|string',
            'jtl_client_secret' => 'required|string',
            'jtl_tenant_id'     => 'required|string',
        ]);

        $tenant = auth()->user()->tenant;

        $tenant->jtl_cloud_client_id     = $request->jtl_client_id;
        $tenant->jtl_cloud_client_secret = Crypt::encryptString($request->jtl_client_secret);
        $tenant->jtl_cloud_tenant_id     = $request->jtl_tenant_id;
        $tenant->save();

        return redirect()->route('jtl-cloud.show')->with('success', 'JTL-Wawi Cloud API Verbindung gespeichert.');
    }

    public function test(Request $request)
    {
        $request->validate([
            'jtl_client_id'     => 'required|string',
            'jtl_client_secret' => 'required|string',
            'jtl_tenant_id'     => 'required|string',
        ]);

        $tenant = auth()->user()->tenant;
        $password = $request->jtl_client_secret;

        if (blank($password) && $tenant->jtl_cloud_client_secret) {
            $password = Crypt::decryptString($tenant->jtl_cloud_client_secret);
        }

        $clientId = $request->jtl_client_id;
        if (blank($clientId) && $tenant->jtl_cloud_client_id) {
            $clientId = $tenant->jtl_cloud_client_id;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Basic ' . base64_encode("$clientId:$password"),
            ])->post('https://auth.jtl-cloud.com/oauth2/token', [
                'grant_type' => 'client_credentials'
            ]);

            if ($response->failed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cloud API-Authentifizierung fehlgeschlagen: ' . $response->body(),
                ]);
            }

            $data = $response->json();

            return response()->json([
                'success'   => true,
                'message'   => 'Cloud API-Authentifizierung erfolgreich!',
                'token_type' => $data['token_type'],
                'expires_in' => $data['expires_in'],
                'tenant_id'  => $request->jtl_tenant_id,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Cloud API-Authentifizierung fehlgeschlagen: ' . $e->getMessage(),
            ]);
        }
    }
}
