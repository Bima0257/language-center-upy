<?php

namespace App\Http\Requests\PendaftaranUjian;

use Illuminate\Foundation\Http\FormRequest;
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
            'ujian_id' => ['required', 'uuid', 'exists:ujian,id'],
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

            $catatan = trim(html_entity_decode(strip_tags((string) $this->input('catatan_admin'))));

            if ($catatan === '') {
                $validator->errors()->add('catatan_admin', 'Catatan admin wajib diisi.');
            }
        }];
    }
}
