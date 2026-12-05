<?php

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Mews\Purifier\Facades\Purifier;

class PerbaruiVisiMisiRequest extends FormRequest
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
            'visi' => ['required', 'string', 'max:10000'],
            'misi' => ['required', 'array', 'min:1', 'max:10'],
            'misi.*' => ['required', 'string', 'max:2000'],
            'aktif' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $misi = $this->input('misi');

        $this->merge([
            'visi' => $this->bersihkanHtml($this->input('visi')),
            'misi' => is_array($misi)
                ? array_map(fn (mixed $item): mixed => $this->bersihkanHtml($item), $misi)
                : $misi,
        ]);
    }

    private function bersihkanHtml(mixed $nilai): mixed
    {
        return is_string($nilai) ? Purifier::clean($nilai) : $nilai;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'visi.required' => 'Visi wajib diisi.',
            'visi.max' => 'Visi maksimal 10.000 karakter.',
            'misi.required' => 'Misi wajib diisi.',
            'misi.array' => 'Daftar misi tidak valid.',
            'misi.min' => 'Minimal satu misi harus diisi.',
            'misi.max' => 'Maksimal 10 misi.',
            'misi.*.required' => 'Setiap misi wajib diisi.',
            'misi.*.max' => 'Setiap misi maksimal 2.000 karakter.',
            'aktif.boolean' => 'Status aktif tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'visi' => 'visi',
            'misi' => 'misi',
            'misi.*' => 'misi',
            'aktif' => 'status aktif',
        ];
    }
}
