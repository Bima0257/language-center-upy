<?php

namespace App\Http\Requests\Cms;

class PerbaruiSlideHeroRequest extends SimpanSlideHeroRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'hapus_gambar' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'hapus_gambar.boolean' => 'Pilihan hapus gambar tidak valid.',
        ];
    }
}
