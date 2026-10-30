<?php

namespace App\Enums;

enum OrderUnit: string
{
    case HOUR = 'h';
    case KILOMETER = 'km';
    case PIECE = 'stk';

    public static function normalize(?string $unit): self
    {
        return match (strtolower(trim((string) $unit))) {
            'std', 'std.', 'h', 'stunde', 'stunden' => self::HOUR,
            'km', 'kilometer' => self::KILOMETER,
            default => self::PIECE,
        };
    }

    public function zugferdCode(): string
    {
        return match ($this) {
            self::HOUR => 'HUR',
            self::KILOMETER => 'KMT',
            self::PIECE => 'C62',
        };
    }
}
