<?php

namespace App\Traits;

use Illuminate\Support\Facades\Crypt;

trait Encryptable
{
    protected function encryptValue(string $value): string
    {
        return Crypt::encryptString($value);
    }

    protected function decryptValue(string $value): string
    {
        return Crypt::decryptString($value);
    }

    protected function encryptIfPresent(?string $value): ?string
    {
        return $value ? $this->encryptValue($value) : $value;
    }

    protected function decryptIfPresent(?string $value): ?string
    {
        if (empty($value)) {
            return $value;
        }

        try {
            return $this->decryptValue($value);
        } catch (\Throwable) {
            return $value;
        }
    }
}
