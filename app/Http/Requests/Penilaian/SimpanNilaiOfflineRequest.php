<?php

namespace App\Http\Requests\Penilaian;

use Illuminate\Foundation\Http\FormRequest;

class SimpanNilaiOfflineRequest extends FormRequest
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
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*' => ['required', 'numeric', 'min:0', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nilai.required' => 'Nilai section wajib diisi.',
            'nilai.array' => 'Format nilai section tidak valid.',
            'nilai.min' => 'Minimal satu section harus diisi.',
            'nilai.*.required' => 'Nilai section wajib diisi.',
            'nilai.*.numeric' => 'Nilai section harus berupa angka.',
            'nilai.*.min' => 'Nilai section tidak boleh negatif.',
            'nilai.*.max' => 'Nilai section terlalu besar.',
        ];
    }
}
