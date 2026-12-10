<?php

namespace App\Http\Controllers\OneTimeLink;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Email\EmailSettingsController;
use App\Mail\OneTimeLinkGuestMail;
use App\Models\OneTimeLink\OneTimeLink;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;

class OneTimeLinkController extends Controller
{
    public function index()
    {
        $links = OneTimeLink::on('tenant')
            ->when(! auth()->user()->canManageUsers(), fn ($query) => $query->where('user_id', auth()->id()))
            ->latest()
            ->paginate(25);

        return view('one-time-links.index', compact('links'));
    }

    public function create()
    {
        return view('one-time-links.create', ['categories' => OneTimeLink::CATEGORIES]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|in:'.implode(',', array_keys(OneTimeLink::CATEGORIES)),
            'guest_name' => 'nullable|string|max:255',
            'guest_email' => 'nullable|email|max:255',
            'send_to_guest' => 'nullable|boolean',
            'username' => 'nullable|string|max:255',
            'secret' => 'required|string|max:10000',
            'url' => 'nullable|url|max:2048',
            'note' => 'nullable|string|max:5000',
            'expires_at' => 'required|date|after:now',
        ]);
        $expiresAt = Carbon::parse($data['expires_at']);
        abort_if($expiresAt->gt(now()->addDays(30)), 422, 'OneTimeLinks dürfen maximal 30 Tage gültig sein.');
        abort_if($request->boolean('send_to_guest') && empty($data['guest_email']), 422, 'Für den E-Mail-Versand wird eine Gast-E-Mail-Adresse benötigt.');

        $token = Str::random(64);
        $link = OneTimeLink::on('tenant')->create([
            'user_id' => auth()->id(),
            'title' => $data['title'],
            'category' => $data['category'],
            'guest_name' => $data['guest_name'] ?? null,
            'guest_email' => $data['guest_email'] ?? null,
            'payload' => [
                'username' => $data['username'] ?? null,
                'secret' => $data['secret'],
                'url' => $data['url'] ?? null,
                'note' => $data['note'] ?? null,
            ],
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt,
        ]);
        $shareUrl = route('otl.share.show', $token);

        if ($request->boolean('send_to_guest')) {
            $tenant = $request->user()->tenant;

            try {
                $mail = new OneTimeLinkGuestMail($link, $tenant, $shareUrl);
                $sent = EmailSettingsController::sendFromTenant(
                    $tenant,
                    fn ($mailer) => $mailer->to($link->guest_email)->send($mail),
                );

                if (! $sent) {
                    Mail::to($link->guest_email)->send($mail);
                }

                $link->update(['sent_at' => now()]);
            } catch (\Throwable $exception) {
                report($exception);

                return redirect()->route('otl.index')
                    ->with('share_url', $shareUrl)
                    ->with('error', 'Der Gästelink wurde erstellt, konnte aber nicht per E-Mail versendet werden.');
            }
        }

        return redirect()->route('otl.index')->with('share_url', $shareUrl);
    }

    public function destroy(OneTimeLink $oneTimeLink)
    {
        abort_unless($oneTimeLink->user_id === auth()->id() || auth()->user()->canManageUsers(), 403);
        $oneTimeLink->delete();

        return back()->with('success', 'OneTimeLink gelöscht.');
    }

    public function revoke(OneTimeLink $oneTimeLink)
    {
        abort_unless($oneTimeLink->user_id === auth()->id() || auth()->user()->canManageUsers(), 403);
        abort_unless($oneTimeLink->isAvailable(), 422, 'Dieser OneTimeLink kann nicht mehr widerrufen werden.');

        $oneTimeLink->update(['revoked_at' => now()]);

        return back()->with('success', 'OneTimeLink wurde widerrufen.');
    }
}
