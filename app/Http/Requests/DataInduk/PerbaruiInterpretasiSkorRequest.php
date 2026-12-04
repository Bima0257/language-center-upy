<?php

namespace App\Http\Requests\DataInduk;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerbaruiInterpretasiSkorRequest extends FormRequest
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
        $interpretasi = $this->route('interpretasiSkor');

        return [
            'program_tes_id' => ['required', 'uuid', 'exists:program_tes,id'],
            'skor_minimum' => [
                'required',
                'integer',
                'min:0',
                Rule::unique('interpretasi_skor', 'skor_minimum')
                    ->where(fn ($query) => $query->where('skema_penilaian_id', $interpretasi?->skema_penilaian_id))
                    ->ignore($interpretasi?->id),
            ],
            'skor_maksimum' => ['required', 'integer', 'gte:skor_minimum'],
            'tingkat_cefr' => ['required', 'string', 'max:10'],
            'label_tingkat' => ['required', 'string', 'max:50'],
            'lulus' => ['boolean'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }
}
