<?php

declare(strict_types=1);

namespace App\Http\Requests\Otl;

use Illuminate\Foundation\Http\FormRequest;

class AnswerOtlRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['payload' => ['required', 'string', 'max:'.config('otl.max_payload_chars')]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['payload.max' => 'Der Text ist zu lang (höchstens etwa 100 KB).'];
    }
}
