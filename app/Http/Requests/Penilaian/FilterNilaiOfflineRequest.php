<?php

namespace App\Http\Requests\Penilaian;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterNilaiOfflineRequest extends FormRequest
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
            'q' => ['nullable', 'string', 'max:100'],
            'status_nilai' => ['nullable', Rule::in(['belum', 'sudah'])],
            'f_status_nilai' => ['nullable', Rule::in(['belum', 'sudah'])],
            'program_tes_id' => ['nullable', 'uuid', 'exists:program_tes,id'],
            'f_program_tes_id' => ['nullable', 'uuid', 'exists:program_tes,id'],
            'ujian_id' => ['nullable', 'uuid', 'exists:ujian,id'],
            'f_ujian_id' => ['nullable', 'uuid', 'exists:ujian,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', Rule::in([15, 25, 50, 100])],
        ];
    }
}
