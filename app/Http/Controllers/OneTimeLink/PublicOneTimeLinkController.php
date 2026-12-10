<?php

namespace App\Http\Controllers\OneTimeLink;

use App\Http\Controllers\Controller;
use App\Models\OneTimeLink\OneTimeLink;
use Illuminate\Support\Facades\DB;

class PublicOneTimeLinkController extends Controller
{
    public function show(string $token)
    {
        $link = OneTimeLink::withoutGlobalScope('tenant')->where('token_hash', hash('sha256', $token))->first();

        if (! $link?->isAvailable()) {
            return $this->goneResponse();
        }

        return response()->view('one-time-links.share', compact('token', 'link'), 200, ['Cache-Control' => 'no-store, private']);
    }

    public function consume(string $token)
    {
        $link = DB::transaction(function () use ($token) {
            $link = OneTimeLink::withoutGlobalScope('tenant')->where('token_hash', hash('sha256', $token))->lockForUpdate()->first();

            if (! $link?->isAvailable()) {
                return null;
            }

            $link->update(['used_at' => now()]);

            return $link;
        });

        if (! $link) {
            return $this->goneResponse();
        }

        return response()->view('one-time-links.reveal', compact('link'), 200, ['Cache-Control' => 'no-store, private']);
    }

    private function goneResponse()
    {
        return response()->view('one-time-links.gone', [], 410, ['Cache-Control' => 'no-store, private']);
    }
}
