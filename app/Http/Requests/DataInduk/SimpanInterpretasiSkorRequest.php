<?php

namespace App\Http\Requests\DataInduk;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanInterpretasiSkorRequest extends FormRequest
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
            'skema_penilaian_id' => ['required', 'uuid', 'exists:skema_penilaian,id'],
            'program_tes_id' => ['required', 'uuid', 'exists:program_tes,id'],
            'skor_minimum' => [
                'required',
                'integer',
                'min:0',
                Rule::unique('interpretasi_skor', 'skor_minimum')
                    ->where(fn ($query) => $query->where('skema_penilaian_id', $this->input('skema_penilaian_id'))),
            ],
            'skor_maksimum' => ['required', 'integer', 'gte:skor_minimum'],
            'tingkat_cefr' => ['required', 'string', 'max:10'],
            'label_tingkat' => ['required', 'string', 'max:50'],
            'lulus' => ['boolean'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }
}
