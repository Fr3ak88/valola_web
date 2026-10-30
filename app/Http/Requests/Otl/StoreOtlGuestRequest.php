<?php

declare(strict_types=1);

namespace App\Http\Requests\Otl;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOtlGuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'public_key' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{87}$/'],
            'expires_in' => ['required', 'integer', Rule::in(array_keys(config('otl.request_expiry')))],
            'notify' => ['boolean'],
            'label' => ['nullable', 'string', 'max:120'],
            'guest_message' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['expires_in' => 'Gültigkeit', 'label' => 'Bezeichnung', 'guest_message' => 'Nachricht an den Gast'];
    }
}
