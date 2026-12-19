<?php

namespace App\Http\Requests\DataInduk;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterSertifikatRequest extends FormRequest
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
            'f_status' => ['nullable', Rule::in(['aktif', 'kadaluarsa', 'dicabut'])],
            'program_tes_id' => ['nullable', 'uuid', 'exists:program_tes,id'],
            'f_program_tes_id' => ['nullable', 'uuid', 'exists:program_tes,id'],
            'f_ujian_id' => ['nullable', 'uuid', 'exists:ujian,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
            'sort' => ['nullable', Rule::in(['nomor_sertifikat', 'diterbitkan_pada', 'berlaku_hingga'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
