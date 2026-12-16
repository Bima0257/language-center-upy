<?php

namespace App\Http\Requests\DataInduk;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class PerbaruiProgramStudiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('kode')) {
            $this->merge(['kode' => Str::upper(trim((string) $this->input('kode')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $programStudiId = $this->route('programStudi')->id;

        return [
            'fakultas_id' => ['required', 'uuid', 'exists:fakultas,id'],
            'nama' => ['required', 'string', 'max:100', 'unique:program_studi,nama,'.$programStudiId],
            'kode' => ['required', 'string', 'max:20', 'unique:program_studi,kode,'.$programStudiId],
            'aktif' => ['boolean'],
        ];
    }
}
