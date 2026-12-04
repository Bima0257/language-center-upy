<?php

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

class UrutkanLangkahAlurTesRequest extends FormRequest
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
            'langkah' => ['required', 'array', 'min:1'],
            'langkah.*' => ['required', 'uuid', 'distinct', 'exists:langkah_alur_tes,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'langkah.required' => 'Daftar langkah wajib dikirim.',
            'langkah.array' => 'Daftar langkah tidak valid.',
            'langkah.min' => 'Daftar langkah tidak boleh kosong.',
            'langkah.*.uuid' => 'ID langkah tidak valid.',
            'langkah.*.distinct' => 'Daftar langkah memuat ID ganda.',
            'langkah.*.exists' => 'Langkah tidak ditemukan.',
        ];
    }
}
