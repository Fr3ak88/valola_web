<?php

declare(strict_types=1);

namespace App\Enums;

enum OtlStatus: string
{
    case Uploading = 'uploading';
    case Open = 'open';
    case Downloading = 'downloading';
    case Waiting = 'waiting';
    case Answered = 'answered';
    case Opened = 'opened';
    case Expired = 'expired';
    case Deleted = 'deleted';
    case Locked = 'locked';

    public function label(): string
    {
        return match ($this) {
            self::Uploading => 'Wird hochgeladen',
            self::Open => 'Offen',
            self::Downloading => 'Wird heruntergeladen',
            self::Waiting => 'Wartet auf Antwort',
            self::Answered => 'Beantwortet',
            self::Opened => 'Abgerufen',
            self::Expired => 'Abgelaufen',
            self::Deleted => 'Gelöscht',
            self::Locked => 'Gesperrt (Fehlversuche)',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Uploading, self::Open, self::Downloading, self::Waiting, self::Answered], true);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Open, self::Waiting => 'text-bg-primary',
            self::Uploading, self::Downloading => 'text-bg-info',
            self::Answered => 'text-bg-warning',
            self::Opened => 'text-bg-success',
            self::Expired, self::Deleted => 'text-bg-secondary',
            self::Locked => 'text-bg-danger',
        };
    }
}
