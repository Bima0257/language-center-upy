<?php

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

class UrutkanFaqRequest extends FormRequest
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
            'faq' => ['required', 'array', 'min:1'],
            'faq.*' => ['required', 'uuid', 'distinct', 'exists:faq,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'faq.required' => 'Daftar FAQ wajib dikirim.',
            'faq.array' => 'Daftar FAQ tidak valid.',
            'faq.min' => 'Daftar FAQ tidak boleh kosong.',
            'faq.*.uuid' => 'ID FAQ tidak valid.',
            'faq.*.distinct' => 'Daftar FAQ memuat ID ganda.',
            'faq.*.exists' => 'FAQ tidak ditemukan.',
        ];
    }
}
