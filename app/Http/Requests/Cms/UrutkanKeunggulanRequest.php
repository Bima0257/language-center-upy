<?php

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

class UrutkanKeunggulanRequest extends FormRequest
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
            'keunggulan' => ['required', 'array', 'min:1'],
            'keunggulan.*' => ['required', 'uuid', 'distinct', 'exists:keunggulan_platform,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keunggulan.required' => 'Daftar keunggulan wajib dikirim.',
            'keunggulan.array' => 'Daftar keunggulan tidak valid.',
            'keunggulan.min' => 'Daftar keunggulan tidak boleh kosong.',
            'keunggulan.*.uuid' => 'ID keunggulan tidak valid.',
            'keunggulan.*.distinct' => 'Daftar keunggulan memuat ID ganda.',
            'keunggulan.*.exists' => 'Keunggulan tidak ditemukan.',
        ];
    }
}
