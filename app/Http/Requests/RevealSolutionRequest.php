<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RevealSolutionRequest extends FormRequest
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
            'attempts' => ['required', 'integer', 'min:0'],
            'hints_opened' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attempts.required' => 'Jumlah percobaan wajib dikirim.',
            'attempts.integer' => 'Jumlah percobaan harus berupa angka.',
            'hints_opened.required' => 'Jumlah petunjuk terbuka wajib dikirim.',
            'hints_opened.integer' => 'Jumlah petunjuk terbuka harus berupa angka.',
        ];
    }
}
