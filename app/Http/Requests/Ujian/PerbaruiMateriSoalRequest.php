<?php

namespace App\Http\Requests\Ujian;

use App\Support\BatasUnggahan;
use Illuminate\Foundation\Http\FormRequest;

class PerbaruiMateriSoalRequest extends FormRequest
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
            'judul' => ['required', 'string', 'max:5000'],
            'isi_teks' => ['nullable', 'string'],
            'berkas_audio' => [
                'nullable',
                'file',
                'mimes:mp3',
                'max:'.BatasUnggahan::maksKb('audio'),
            ],
            'berkas_gambar' => [
                'nullable',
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
            'berkas_gambar.dimensions' => BatasUnggahan::pesanDimensi(),
        ];
    }
}
