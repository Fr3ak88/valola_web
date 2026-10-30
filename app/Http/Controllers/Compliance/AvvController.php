<?php

namespace App\Http\Controllers\Compliance;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;

class AvvController extends Controller
{
    private const VERSION = '1.0';

    public function show(Request $request)
    {
        return view('avv.show', [
            'tenant' => $request->user()->tenant,
            'version' => self::VERSION,
        ]);
    }

    public function accept(Request $request)
    {
        $request->validate([
            'avv_accepted' => ['accepted'],
        ], [
            'avv_accepted.accepted' => __('shared.avv_required'),
        ]);

        $request->user()->tenant->update([
            'avv_accepted_at' => now(),
            'avv_version' => self::VERSION,
            'avv_accepted_ip' => $request->ip(),
        ]);

        return redirect()->route('payment.show');
    }
}
