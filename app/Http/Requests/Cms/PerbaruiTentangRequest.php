<?php

namespace App\Http\Requests\Cms;

use App\Support\BatasUnggahan;
use Illuminate\Foundation\Http\FormRequest;
use Mews\Purifier\Facades\Purifier;

class PerbaruiTentangRequest extends FormRequest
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
            'judul' => ['required', 'string', 'max:120'],
            'deskripsi' => ['required', 'string', 'max:10000'],
            'poin' => ['nullable', 'array', 'max:10'],
            'poin.*.judul' => ['required', 'string', 'max:150'],
            'poin.*.deskripsi' => ['nullable', 'string', 'max:500'],
            'gambar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.BatasUnggahan::maksKb(),
                BatasUnggahan::aturanDimensi(),
            ],
            'teks_alternatif' => ['nullable', 'string', 'max:150'],
            'aktif' => ['boolean'],
            'hapus_gambar' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('deskripsi'))) {
            $this->merge([
                'deskripsi' => Purifier::clean($this->input('deskripsi')),
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul wajib diisi.',
            'judul.max' => 'Judul maksimal 120 karakter.',
            'deskripsi.required' => 'Deskripsi wajib diisi.',
            'deskripsi.max' => 'Deskripsi maksimal 10.000 karakter.',
            'poin.array' => 'Daftar poin tidak valid.',
            'poin.max' => 'Maksimal 10 poin.',
            'poin.*.judul.required' => 'Judul poin wajib diisi.',
            'poin.*.judul.max' => 'Judul poin maksimal 150 karakter.',
            'poin.*.deskripsi.max' => 'Deskripsi poin maksimal 500 karakter.',
            'gambar.image' => 'File harus berupa gambar.',
            'gambar.mimes' => 'Gambar harus berformat JPG, PNG, atau WebP.',
            'gambar.max' => 'Ukuran gambar maksimal '.round(BatasUnggahan::maksKb() / 1024, 1).'MB.',
            'gambar.dimensions' => BatasUnggahan::pesanDimensi(),
            'teks_alternatif.max' => 'Teks alternatif maksimal 150 karakter.',
            'aktif.boolean' => 'Status aktif tidak valid.',
            'hapus_gambar.boolean' => 'Pilihan hapus gambar tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'judul' => 'judul',
            'deskripsi' => 'deskripsi',
            'poin' => 'poin',
            'poin.*.judul' => 'judul poin',
            'poin.*.deskripsi' => 'deskripsi poin',
            'gambar' => 'gambar',
            'teks_alternatif' => 'teks alternatif',
            'aktif' => 'status aktif',
        ];
    }
}
