<?php

namespace App\Http\Requests\Ujian;

use Illuminate\Foundation\Http\FormRequest;

class SimpanMateriSoalRequest extends FormRequest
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
            'bank_soal_id' => ['required', 'uuid', 'exists:bank_soal,id'],
            'judul' => ['required', 'string', 'max:5000'],
            'isi_teks' => ['nullable', 'string'],
            'berkas_audio' => ['nullable', 'file', 'mimes:mp3,wav,ogg,m4a', 'max:51200'],
            'berkas_gambar' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:'.config('image.max_kb'),
                'dimensions:max_width=12000,max_height=12000',
            ],
        ];
    }
}
