<?php

namespace App\Http\Requests\Penilaian;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterNilaiOfflineMassalRequest extends FormRequest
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
            'program_tes_id' => ['required', 'uuid', 'exists:program_tes,id'],
            'ujian_id' => ['nullable', 'uuid', 'exists:ujian,id'],
            'f_ujian_id' => ['nullable', 'uuid', 'exists:ujian,id'],
            'q' => ['nullable', 'string', 'max:100'],
            'status_nilai' => ['nullable', Rule::in(['belum', 'sudah'])],
            'f_status_nilai' => ['nullable', Rule::in(['belum', 'sudah'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'program_tes_id.required' => 'Program tes wajib dipilih.',
            'program_tes_id.uuid' => 'Program tes tidak valid.',
            'program_tes_id.exists' => 'Program tes tidak ditemukan.',
        ];
    }
}
