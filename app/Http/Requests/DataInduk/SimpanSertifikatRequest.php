<?php

namespace App\Http\Requests\DataInduk;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanSertifikatRequest extends FormRequest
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
            'sesi_ujian_id' => [
                'required',
                'uuid',
                'exists:sesi_ujian,id',
                Rule::unique('sertifikat', 'sesi_ujian_id'),
            ],
        ];
    }
}
