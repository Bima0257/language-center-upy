<?php

namespace App\Http\Requests\DataInduk;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CabutSertifikatRequest extends FormRequest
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
            'alasan' => ['required', 'string', 'max:500'],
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

            $alasan = (string) preg_replace(
                '/[\s\x{00A0}]+/u',
                '',
                html_entity_decode(strip_tags((string) $this->input('alasan')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            );

            if ($alasan === '') {
                $validator->errors()->add('alasan', 'Alasan pencabutan wajib diisi.');
            }
        }];
    }
}
