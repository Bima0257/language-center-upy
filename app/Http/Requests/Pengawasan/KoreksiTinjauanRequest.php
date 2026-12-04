<?php

namespace App\Http\Requests\Pengawasan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'status_tinjauan' => ['required', Rule::in(['sah', 'ujian_ulang', 'dibatalkan'])],
            'catatan_koreksi' => ['required', 'string', 'max:2000'],
        ];
    }
}
