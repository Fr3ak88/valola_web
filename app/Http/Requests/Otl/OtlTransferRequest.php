<?php

declare(strict_types=1);

namespace App\Http\Requests\Otl;

use Illuminate\Foundation\Http\FormRequest;

class OtlTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['sometimes', 'integer', 'min:0'],
            'count' => ['sometimes', 'integer', 'min:1', 'max:'.config('otl.files.targets_per_request')],
            'upto' => ['sometimes', 'integer', 'min:0'],
            'token' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    public function fromChunk(): int
    {
        return (int) $this->validated('from', 0);
    }

    public function chunkCount(): int
    {
        return (int) $this->validated('count', config('otl.files.targets_per_request'));
    }

    public function uptoChunk(): int
    {
        return (int) $this->validated('upto', 0);
    }

    public function transferToken(): ?string
    {
        $token = $this->validated('token');

        return is_string($token) ? $token : null;
    }
}
