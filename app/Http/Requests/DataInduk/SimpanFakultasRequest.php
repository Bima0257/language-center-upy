<?php

namespace App\Http\Requests\DataInduk;

use Illuminate\Foundation\Http\FormRequest;

class SimpanFakultasRequest extends FormRequest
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
            'nama' => ['required', 'string', 'max:100', 'unique:fakultas,nama'],
            'kode' => ['required', 'string', 'max:20', 'unique:fakultas,kode'],
            'aktif' => ['boolean'],
        ];
    }
}
