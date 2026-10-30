<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Billing\Angebot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AngebotController extends Controller
{
    public function index(Request $request)
    {
        $angebote = Angebot::where('customer_id', $request->user('customer')->id)->whereNotIn('status', [Angebot::STATUS_ENTWURF])->latest()->paginate(15);
        return view('customer.angebote.index', compact('angebote'));
    }

    public function show(Request $request, Angebot $angebot)
    {
        abort_unless($angebot->customer_id === $request->user('customer')->id && $angebot->status !== Angebot::STATUS_ENTWURF, 404);
        $angebot->load('positions');
        return view('customer.angebote.show', compact('angebot'));
    }

    public function pdf(Request $request, Angebot $angebot)
    {
        abort_unless($angebot->customer_id === $request->user('customer')->id, 404);
        $version = $angebot->versionen()->latest('version')->firstOrFail();
        return Storage::disk('local')->download($version->pdf_path, "{$angebot->angebotsnummer}.pdf", ['Content-Type' => 'application/pdf']);
    }
}
