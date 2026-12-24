<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitExerciseRequest extends FormRequest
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
            'sql' => ['nullable', 'string', 'max:10000'],
            'selected_option' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sql.string' => 'Query SQL harus berupa teks.',
            'sql.max' => 'Query SQL maksimal 10.000 karakter.',
            'selected_option.string' => 'Pilihan jawaban harus berupa teks.',
        ];
    }
}
