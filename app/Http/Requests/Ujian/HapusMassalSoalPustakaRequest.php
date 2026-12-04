<?php

namespace App\Http\Requests\Ujian;

use Illuminate\Foundation\Http\FormRequest;

class HapusMassalSoalPustakaRequest extends FormRequest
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
            'soal_ids' => ['required', 'array', 'min:1'],
            'soal_ids.*' => ['required', 'uuid', 'distinct', 'exists:soal,id'],
        ];
    }
}
