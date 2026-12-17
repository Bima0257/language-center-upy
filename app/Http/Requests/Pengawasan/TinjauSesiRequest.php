<?php

namespace App\Http\Requests\Pengawasan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TinjauSesiRequest extends FormRequest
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
            'status_tinjauan' => ['required', Rule::in(['sah', 'tidak_sah'])],
            'catatan_tinjauan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ((string) $this->input('status_tinjauan') !== 'tidak_sah') {
                return;
            }

            $catatan = (string) preg_replace(
                '/[\s\x{00A0}]+/u',
                '',
                html_entity_decode(strip_tags((string) $this->input('catatan_tinjauan')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            );

            if ($catatan === '') {
                $validator->errors()->add('catatan_tinjauan', 'Catatan tinjauan wajib diisi untuk keputusan tidak valid.');
            }
        }];
    }
}
