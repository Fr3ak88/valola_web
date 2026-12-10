<?php

declare(strict_types=1);

namespace App\Http\Requests\ImportExport;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportDatevRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'chart_of_accounts' => ['required', 'string', Rule::in(['SKR03', 'SKR04'])],
            'advisor_number' => ['required', 'string', 'regex:/^\d{1,7}$/'],
            'client_number' => ['required', 'string', 'regex:/^\d{1,5}$/'],
            'account_length' => ['required', 'integer', 'between:4,8'],
            'receivable_account' => ['required', 'string', 'regex:/^\d{4,8}$/'],
            'revenue_account' => ['required', 'string', 'regex:/^\d{4,8}$/'],
            'tax_key' => ['required', 'string', 'regex:/^\d{1,2}$/'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'chart_of_accounts' => 'Kontenrahmen',
            'advisor_number' => 'Beraternummer',
            'client_number' => 'Mandantennummer',
            'account_length' => 'Sachkontenlänge',
            'receivable_account' => 'Forderungskonto',
            'revenue_account' => 'Erlöskonto',
            'tax_key' => 'BU-Schlüssel',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Für den DATEV-Export ist :attribute erforderlich.',
            'advisor_number.regex' => 'Die Beraternummer darf nur aus bis zu sieben Ziffern bestehen.',
            'client_number.regex' => 'Die Mandantennummer darf nur aus bis zu fünf Ziffern bestehen.',
        ];
    }
}
