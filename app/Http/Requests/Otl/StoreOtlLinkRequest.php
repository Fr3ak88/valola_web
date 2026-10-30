<?php

declare(strict_types=1);

namespace App\Http\Requests\Otl;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOtlLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'payload' => ['required', 'string', 'max:'.config('otl.max_payload_chars')],
            'auth_hash' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'expires_in' => ['required', 'integer', Rule::in(array_keys(config('otl.link_expiry')))],
            'has_password' => ['boolean'],
            'notify' => ['boolean'],
            'label' => ['nullable', 'string', 'max:120'],
            'files' => ['nullable', 'array', 'max:'.config('otl.files.max_files')],
            'files.*' => ['integer', 'min:0', 'max:'.config('otl.files.max_file_bytes')],
        ];
    }

    /** @return list<int> */
    public function fileSizes(): array
    {
        return array_map('intval', array_values($this->validated('files') ?? []));
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['payload' => 'Inhalt', 'expires_in' => 'Gültigkeit', 'label' => 'Bezeichnung'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'payload.max' => 'Der Text ist zu lang (höchstens etwa 100 KB).',
            'files.max' => 'Höchstens :max Dateien je Link.',
            'files.*.max' => 'Eine Datei ist zu groß (höchstens '.(int) (config('otl.files.max_file_bytes') / 1024 ** 3).' GB).',
        ];
    }
}
