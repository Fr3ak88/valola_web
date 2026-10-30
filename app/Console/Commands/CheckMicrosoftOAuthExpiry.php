<?php

namespace App\Console\Commands;

use App\Models\Email\EmailOAuthProvider;
use App\Models\User;
use App\Notifications\MicrosoftOAuthExpiryReminder;
use Illuminate\Console\Command;

class CheckMicrosoftOAuthExpiry extends Command
{
    protected $signature = 'email:check-microsoft-oauth-expiry';

    protected $description = 'Erinnert Superadmins an ablaufende Microsoft OAuth Client-Secrets';

    public function handle(): int
    {
        $provider = EmailOAuthProvider::where('provider', 'microsoft')
            ->whereNotNull('client_secret_expires_at')
            ->whereNull('expiry_reminder_sent_at')
            ->first();

        if (! $provider || $provider->client_secret_expires_at->isAfter(today()->addDays(30))) {
            return self::SUCCESS;
        }

        User::where('role', User::ROLE_SUPERADMIN)
            ->get()
            ->each(fn (User $user) => $user->notify(new MicrosoftOAuthExpiryReminder($provider->client_secret_expires_at->format('d.m.Y'))));

        $provider->update(['expiry_reminder_sent_at' => now()]);

        return self::SUCCESS;
    }
}
