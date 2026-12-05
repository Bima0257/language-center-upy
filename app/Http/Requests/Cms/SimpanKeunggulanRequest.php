<?php

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanKeunggulanRequest extends FormRequest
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
            'judul' => ['required', 'string', 'max:120'],
            'deskripsi' => ['required', 'string', 'max:300'],
            'ikon' => [
                'required',
                'string',
                'max:50',
                Rule::in(array_keys(config('keunggulan.ikon'))),
            ],
            'aktif' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul keunggulan wajib diisi.',
            'judul.max' => 'Judul keunggulan maksimal 120 karakter.',
            'deskripsi.required' => 'Deskripsi keunggulan wajib diisi.',
            'deskripsi.max' => 'Deskripsi keunggulan maksimal 300 karakter.',
            'ikon.required' => 'Ikon keunggulan wajib dipilih.',
            'ikon.in' => 'Ikon keunggulan tidak valid.',
            'aktif.boolean' => 'Status aktif tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'judul' => 'judul',
            'deskripsi' => 'deskripsi',
            'ikon' => 'ikon',
            'aktif' => 'status aktif',
        ];
    }
}
