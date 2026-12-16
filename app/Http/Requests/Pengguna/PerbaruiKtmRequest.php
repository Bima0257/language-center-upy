<?php

namespace App\Http\Requests\Pengguna;

use App\Support\BatasUnggahan;
use Illuminate\Foundation\Http\FormRequest;

class PerbaruiKtmRequest extends FormRequest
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
            'ktm' => [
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
            'ktm.required' => 'Pilih file KTM terlebih dahulu.',
            'ktm.image' => 'File harus berupa gambar.',
            'ktm.mimes' => 'KTM harus berformat JPG, PNG, atau WebP.',
            'ktm.max' => 'Ukuran KTM maksimal '.round(BatasUnggahan::maksKb() / 1024, 1).'MB.',
            'ktm.dimensions' => BatasUnggahan::pesanDimensi(),
        ];
    }
}
