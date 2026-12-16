<?php

namespace App\Http\Requests\Pengawasan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KoreksiTinjauanRequest extends FormRequest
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
            'catatan_koreksi' => ['required', 'string', 'max:2000'],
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

            $catatan = (string) preg_replace(
                '/[\s\x{00A0}]+/u',
                '',
                html_entity_decode(strip_tags((string) $this->input('catatan_koreksi')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            );

            if ($catatan === '') {
                $validator->errors()->add('catatan_koreksi', 'Catatan koreksi wajib diisi.');
            }
        }];
    }
}
