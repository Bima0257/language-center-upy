<?php

namespace App\Http\Requests\DataInduk;

use Illuminate\Foundation\Http\FormRequest;

class PerbaruiFakultasRequest extends FormRequest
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
        $fakultasId = $this->route('fakultas')->id;

        return [
            'nama' => ['required', 'string', 'max:100', 'unique:fakultas,nama,'.$fakultasId],
            'kode' => ['required', 'string', 'max:20', 'unique:fakultas,kode,'.$fakultasId],
            'aktif' => ['boolean'],
        ];
    }
}
