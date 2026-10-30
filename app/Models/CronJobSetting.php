<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CronJobSetting extends Model
{
    protected $connection = 'central';

    protected $fillable = [
        'job',
        'enabled',
        'frequency',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    public static function definitions(): array
    {
        return [
            'support-fetch-emails' => [
                'command' => 'support:fetch-emails',
                'label' => 'Support-E-Mails abrufen',
                'description' => 'Erstellt Support-Tickets aus ungelesenen IMAP-E-Mails.',
                'frequency' => 'everyFiveMinutes',
            ],
            'email-check-microsoft-oauth-expiry' => [
                'command' => 'email:check-microsoft-oauth-expiry',
                'label' => 'Microsoft OAuth-Ablauf prüfen',
                'description' => 'Erinnert Superadmins an ablaufende Microsoft OAuth-Client-Secrets.',
                'frequency' => 'daily',
            ],
            'billing-generate-recurring-invoices' => [
                'command' => 'billing:generate-recurring-invoices',
                'label' => 'Wiederkehrende Rechnungen erstellen',
                'description' => 'Erstellt fällige Rechnungen und die zugeordneten Serviceaufträge.',
                'frequency' => 'daily',
            ],
            'billing-generate-job-invoices' => [
                'command' => 'billing:generate-job-invoices',
                'label' => 'Sammelrechnungen für Servicejobs erstellen',
                'description' => 'Erstellt und versendet Sammelrechnungen für erledigte Wartungs- und Außendienstjobs.',
                'frequency' => 'lastDayOfMonth',
            ],
        ];
    }

    public static function frequencies(): array
    {
        return [
            'everyMinute' => 'Jede Minute',
            'everyFiveMinutes' => 'Alle 5 Minuten',
            'everyTenMinutes' => 'Alle 10 Minuten',
            'everyFifteenMinutes' => 'Alle 15 Minuten',
            'everyThirtyMinutes' => 'Alle 30 Minuten',
            'hourly' => 'Stündlich',
            'daily' => 'Täglich',
            'lastDayOfMonth' => 'Letzter Kalendertag im Monat',
        ];
    }
}
