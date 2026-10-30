<?php

declare(strict_types=1);

namespace App\Http\Requests\Otl;

use Illuminate\Foundation\Http\FormRequest;

class OpenOtlLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['proof' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{43}$/']];
    }

    public function proofBytes(): string
    {
        return (string) base64_decode(strtr((string) $this->validated('proof'), '-_', '+/'), true);
    }
}
