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
            'berkas_audio' => [
                'nullable',
                'file',
                'mimes:mp3',
                'max:'.config('audio.max_kb', 51200),
            ],
            'berkas_gambar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.config('image.upload_max_kb', 10240),
                'dimensions:max_width=6000,max_height=6000',
            ],
        ];
    }
}
