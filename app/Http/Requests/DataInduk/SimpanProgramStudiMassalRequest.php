<?php

namespace App\Http\Requests\DataInduk;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SimpanProgramStudiMassalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rows = $this->input('program_studi');

        if (! is_array($rows)) {
            return;
        }

        $this->merge([
            'program_studi' => array_map(function (mixed $row): mixed {
                if (is_array($row) && array_key_exists('kode', $row)) {
                    $row['kode'] = Str::upper(trim((string) $row['kode']));
                }

                return $row;
            }, $rows),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'program_studi' => ['required', 'array', 'min:1', 'max:10'],
            'program_studi.*.nama' => [
                'required',
                'string',
                'max:100',
                'distinct',
                Rule::unique('program_studi', 'nama'),
            ],
            'program_studi.*.kode' => [
                'required',
                'string',
                'max:20',
                'distinct',
                Rule::unique('program_studi', 'kode'),
            ],
            'program_studi.*.aktif' => ['boolean'],
        ];
    }
}
