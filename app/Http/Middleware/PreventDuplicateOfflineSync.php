<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class PreventDuplicateOfflineSync
{
    public function handle(Request $request, Closure $next): Response
    {
        $syncId = $request->header('X-Offline-Sync-ID');

        if (! $syncId || ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $syncId)) {
            return $next($request);
        }

        $query = DB::connection('tenant')->table('offline_sync_requests')->where('id', $syncId);
        $existing = $query->first();

        if ($existing?->status === 'completed') {
            return response()->noContent();
        }

        if ($existing) {
            return response()->json(['message' => 'Offline synchronization is already in progress.'], 409);
        }

        DB::connection('tenant')->table('offline_sync_requests')->insert([
            'id' => $syncId,
            'status' => 'processing',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $next($request);

        if ($response->isSuccessful() || $response->isRedirection()) {
            $query->update(['status' => 'completed', 'updated_at' => now()]);
        } else {
            $query->delete();
        }

        return $response;
    }
}
