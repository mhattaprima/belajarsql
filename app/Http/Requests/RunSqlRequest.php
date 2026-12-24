<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RunSqlRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sql' => ['required', 'string', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sql.required' => 'Query SQL tidak boleh kosong.',
            'sql.string' => 'Query SQL harus berupa teks.',
            'sql.max' => 'Query SQL maksimal 10.000 karakter.',
        ];
    }
}
