<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Stancl\Tenancy\Database\DatabaseManager;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Tenant über Subdomain auflösen
        $host = $request->getHost();

        // A tenant is identified only by its assigned full subdomain.
        $tenant = Tenant::where('domain', $host)->first();

        if (! $tenant) {
            Log::warning('Tenant domain not found.', ['host' => $host]);

            abort(404, 'Kein Tenant für diese Domain gefunden: '.$host);
        }

        $user = $request->user();
        abort_if(
            $user && ! $user->isSuperadmin() && $user->tenant_id !== $tenant->id,
            403,
            'Der Benutzer gehört nicht zu diesem Tenant.',
        );

        tenancy()->initialize($tenant);
        app(DatabaseManager::class)->connectToTenant($tenant);

        // Named routes must remain on the tenant host instead of falling back
        // to APP_URL, which points at the central domain.
        URL::forceRootUrl($request->getSchemeAndHttpHost());
        URL::useAssetOrigin($request->getSchemeAndHttpHost());

        // Tenant-scoped tables retain local foreign keys to the central tenant.
        DB::connection('tenant')->table('tenants')->updateOrInsert(
            ['id' => $tenant->id],
        );

        // Tenant global verfügbar machen
        app()->instance('tenant', $tenant);

        // Für Views verfügbar machen
        view()->share('currentTenant', $tenant);

        return $next($request);
    }
}
