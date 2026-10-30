<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function read(Request $request, string $notificationId): RedirectResponse
    {
        $notification = $request->user()->notifications()->find($notificationId);

        if (! $notification || (
            ! $request->user()->isSuperadmin()
            && ($notification->data['tenant_id'] ?? null) !== $request->user()->tenant_id
        )) {
            abort(404);
        }

        $notification->markAsRead();

        $url = $notification->data['url'] ?? '/dashboard';

        return redirect($url);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications
            ->filter(fn ($notification) => $request->user()->isSuperadmin()
                || ($notification->data['tenant_id'] ?? null) === $request->user()->tenant_id)
            ->each->markAsRead();

        return back();
    }

    public function destroy(Request $request, string $notificationId): RedirectResponse
    {
        $notification = $request->user()->notifications()->find($notificationId);

        if (! $notification || (
            ! $request->user()->isSuperadmin()
            && ($notification->data['tenant_id'] ?? null) !== $request->user()->tenant_id
        )) {
            abort(404);
        }

        $notification->delete();

        return back();
    }
}
