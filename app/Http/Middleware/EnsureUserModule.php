<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserModule
{
    private const MODULE_PATHS = [
        'customers' => 'customers',
        'produkte' => 'products',
        'angebote' => 'offers',
        'rechnungen' => 'invoices',
        'auftraege' => 'invoices',
        'support' => 'support',
        'knowledge-base' => 'support',
        'documents' => 'documents',
        'otl' => 'otl',
        'email' => 'email',
        'email-client' => 'email',
        'import-export' => 'import_export',
        'projectplannung' => 'projectplannung',
        'zeiterfassung' => 'time_tracking',
        'maintenance' => 'maintenance',
        'field-service' => 'field_service',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->segment(1) === 'api'
            ? $request->segment(2)
            : $request->segment(1);
        if ($path === 'settings' && $request->segment(2) === 'email-client') {
            $path = 'email-client';
        }
        if ($path === 'settings' && $request->segment(2) === 'import-export') {
            $path = 'import-export';
        }

        $module = self::MODULE_PATHS[$path] ?? null;

        if ($module !== null && ! $request->user()->hasModule($module)) {
            abort(403, 'Dieses Modul ist für dein Benutzerkonto nicht aktiviert.');
        }

        return $next($request);
    }
}
