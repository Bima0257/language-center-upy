<?php

namespace App\Http\Requests\PendaftaranUjian;

use App\Enums\ModeUjian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TolakSemuaPendaftaranUjianRequest extends FormRequest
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
            'ujian_id' => ['required', 'uuid', Rule::exists('ujian', 'id')->where('mode', ModeUjian::OFFICIAL->value)],
            'catatan_admin' => ['required', 'string', 'max:16000'],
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
                html_entity_decode(strip_tags((string) $this->input('catatan_admin')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            );

            if ($catatan === '') {
                $validator->errors()->add('catatan_admin', 'Catatan admin wajib diisi.');
            }
        }];
    }
}
