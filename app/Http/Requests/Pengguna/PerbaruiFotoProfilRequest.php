<?php

namespace App\Http\Requests\Pengguna;

use App\Support\BatasUnggahan;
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
                'max:'.BatasUnggahan::maksKb(),
                BatasUnggahan::aturanDimensi(),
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
            'foto.max' => 'Ukuran foto profil maksimal '.round(BatasUnggahan::maksKb() / 1024, 1).'MB.',
            'foto.dimensions' => BatasUnggahan::pesanDimensi(),
        ];
    }
}
