<?php

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

class SimpanLangkahAlurTesRequest extends FormRequest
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
            'judul' => ['required', 'string', 'max:100'],
            'deskripsi' => ['required', 'string', 'max:500'],
            'aktif' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul langkah wajib diisi.',
            'judul.max' => 'Judul langkah maksimal 100 karakter.',
            'deskripsi.required' => 'Deskripsi langkah wajib diisi.',
            'deskripsi.max' => 'Deskripsi langkah maksimal 500 karakter.',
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
            'aktif' => 'status aktif',
        ];
    }
}
