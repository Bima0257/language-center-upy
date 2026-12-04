<?php

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

class UrutkanSlideHeroRequest extends FormRequest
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
            'slide' => ['required', 'array', 'min:1'],
            'slide.*' => ['required', 'uuid', 'distinct', 'exists:slide_hero,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slide.required' => 'Daftar slide wajib dikirim.',
            'slide.array' => 'Daftar slide tidak valid.',
            'slide.min' => 'Daftar slide tidak boleh kosong.',
            'slide.*.uuid' => 'ID slide tidak valid.',
            'slide.*.distinct' => 'Daftar slide memuat ID ganda.',
            'slide.*.exists' => 'Slide tidak ditemukan.',
        ];
    }
}
