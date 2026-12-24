<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'exercise_ids' => ['present', 'array'],
            'exercise_ids.*' => ['integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'exercise_ids.present' => 'Daftar latihan wajib dikirim.',
            'exercise_ids.array' => 'Daftar latihan harus berupa array ID.',
            'exercise_ids.*.integer' => 'Setiap ID latihan harus berupa angka bulat.',
        ];
    }
}
