<?php

declare(strict_types=1);

namespace App\Http\Requests\Otl;

use Illuminate\Foundation\Http\FormRequest;

class StartOtlGuestUploadRequest extends FormRequest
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
            'files' => ['required', 'array', 'min:1', 'max:'.config('otl.files.max_files')],
            'files.*' => ['integer', 'min:0', 'max:'.config('otl.files.max_file_bytes')],
            'token' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'files.max' => 'Höchstens :max Dateien.',
            'files.*.max' => 'Eine Datei ist zu groß (höchstens '.(int) (config('otl.files.max_file_bytes') / 1024 ** 3).' GB).',
        ];
    }

    /** @return list<int> */
    public function fileSizes(): array
    {
        return array_map('intval', array_values($this->validated('files')));
    }
}
