<?php

namespace App\Http\Requests\DataInduk;

use App\Enums\JenisSection;
use App\Enums\KetentuanMedia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerbaruiSectionRequest extends FormRequest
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
        $section = $this->route('section');

        return [
            'bank_soal_konteks_id' => ['nullable', 'uuid', 'exists:bank_soal,id'],
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('section', 'nama')
                    ->where(fn ($query) => $query->where('program_tes_id', $section->program_tes_id))
                    ->ignore($section->id),
            ],
            'system_key' => [
                'nullable',
                Rule::enum(JenisSection::class),
                Rule::unique('section', 'system_key')
                    ->where(fn ($query) => $query->where('program_tes_id', $section->program_tes_id))
                    ->ignore($section->id),
            ],
            'deskripsi' => ['nullable', 'string'],
            'petunjuk_pengerjaan' => ['nullable', 'string'],
            'urutan' => [
                'nullable',
                'integer',
                'min:1',
                Rule::unique('section', 'urutan')
                    ->where(fn ($query) => $query->where('program_tes_id', $section->program_tes_id))
                    ->ignore($section->id),
            ],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:600'],
            'aktif' => ['boolean'],
            'ketentuan_materi' => ['nullable', Rule::enum(KetentuanMedia::class)],
            'aturan_media' => ['nullable', 'array:text,audio,image'],
            'aturan_media.text' => ['nullable', Rule::enum(KetentuanMedia::class)],
            'aturan_media.audio' => ['nullable', Rule::enum(KetentuanMedia::class)],
            'aturan_media.image' => ['nullable', Rule::enum(KetentuanMedia::class)],
        ];
    }
}
