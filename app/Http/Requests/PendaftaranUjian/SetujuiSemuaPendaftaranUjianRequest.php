<?php

namespace App\Http\Requests\PendaftaranUjian;

use App\Enums\ModeUjian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetujuiSemuaPendaftaranUjianRequest extends FormRequest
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
        ];
    }
}
