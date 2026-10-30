<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;

class TwoFactorService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(): string
    {
        $secret = '';

        for ($i = 0; $i < 32; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, strlen(self::BASE32_ALPHABET) - 1)];
        }

        return $secret;
    }

    public function provisioningUri(string $email, string $secret): string
    {
        $issuer = config('app.name', 'Valola');

        return 'otpauth://totp/'.rawurlencode($issuer.':'.$email)
            .'?secret='.rawurlencode($secret)
            .'&issuer='.rawurlencode($issuer)
            .'&algorithm=SHA1&digits=6&period=30';
    }

    public function qrCodeDataUri(string $uri): string
    {
        return (new Builder())->build(data: $uri, size: 240)->getDataUri();
    }

    public function verify(string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);

        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $timeSlice = intdiv(time(), 30);

        foreach ([-1, 0, 1] as $offset) {
            if (hash_equals($this->codeForTimeSlice($secret, $timeSlice + $offset), $code)) {
                return true;
            }
        }

        return false;
    }

    public function generateRecoveryCodes(): array
    {
        return collect(range(1, 8))
            ->map(fn () => strtoupper(bin2hex(random_bytes(4))))
            ->all();
    }

    private function codeForTimeSlice(string $secret, int $timeSlice): string
    {
        $hash = hash_hmac('sha1', pack('N*', 0).pack('N*', $timeSlice), $this->base32Decode($secret), true);
        $offset = ord($hash[19]) & 0x0f;
        $value = ((ord($hash[$offset]) & 0x7f) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);

        return str_pad((string) ($value % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $value): string
    {
        $value = strtoupper(rtrim($value, '='));
        $bits = '';

        foreach (str_split($value) as $character) {
            $position = strpos(self::BASE32_ALPHABET, $character);

            if ($position === false) {
                throw new \InvalidArgumentException('Ungültiges TOTP-Secret.');
            }

            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }

        $binary = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $binary .= chr(bindec($byte));
            }
        }

        return $binary;
    }
}
