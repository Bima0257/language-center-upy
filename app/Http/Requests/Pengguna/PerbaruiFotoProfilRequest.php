<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;

class PerbaruiFotoProfilRequest extends FormRequest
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
            'foto' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.config('image.upload_max_kb', 10240),
                'dimensions:max_width=6000,max_height=6000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto.required' => 'Pilih foto profil terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Foto profil harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto profil maksimal '.round(config('image.upload_max_kb', 10240) / 1024, 1).'MB.',
        ];
    }
}
