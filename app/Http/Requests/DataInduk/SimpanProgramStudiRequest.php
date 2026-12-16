<?php

namespace App\Http\Requests\DataInduk;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SimpanProgramStudiRequest extends FormRequest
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
        return [
            'fakultas_id' => [
                'required',
                'uuid',
                Rule::exists('fakultas', 'id')->where(fn ($query) => $query->where('aktif', true)),
            ],
            'nama' => ['required', 'string', 'max:100', 'unique:program_studi,nama'],
            'kode' => ['required', 'string', 'max:20', 'unique:program_studi,kode'],
            'aktif' => ['boolean'],
        ];
    }
}
