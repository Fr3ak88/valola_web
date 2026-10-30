<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class BuchhaltungSettingsController extends Controller
{
    public function edit()
    {
        return view('settings.buchhaltung.edit', [
            'tenant' => auth()->user()->tenant,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'kleinunternehmer' => 'boolean',
            'buchungskonten' => 'nullable|array|max:50',
            'buchungskonten.*.nummer' => 'nullable|string|max:20',
            'buchungskonten.*.bezeichnung' => 'nullable|string|max:255',
            'buchungskonten.*.art' => 'nullable|in:ertrag,aufwand,bilanz',
        ]);

        $tenant = auth()->user()->tenant;
        $istKleinunternehmer = $data['kleinunternehmer'] ?? false;

        if ($istKleinunternehmer && blank($tenant->ust_id) && blank($tenant->steuernummer)) {
            return back()->withErrors([
                'kleinunternehmer' => __('billing.small_business_settings_tax_data_required'),
            ]);
        }

        $buchungskonten = collect($data['buchungskonten'] ?? [])
            ->filter(fn ($konto) => filled($konto['nummer'] ?? null) && filled($konto['bezeichnung'] ?? null))
            ->map(fn ($konto) => ['nummer' => trim($konto['nummer']), 'bezeichnung' => trim($konto['bezeichnung']), 'art' => $konto['art'] ?? 'ertrag'])
            ->values()
            ->all();

        $tenant->update([
            'kleinunternehmer' => $istKleinunternehmer,
            'buchungskonten' => $buchungskonten,
        ]);

        return back()->with('success', __('billing.settings_saved'));
    }
}
