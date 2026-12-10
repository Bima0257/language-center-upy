<?php

namespace App\Http\Requests\PendaftaranUjian;

use App\Support\BatasUnggahan;
use Illuminate\Foundation\Http\FormRequest;

class AjukanPendaftaranUjianRequest extends FormRequest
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
            'bukti_pembayaran' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.BatasUnggahan::maksKb(),
                BatasUnggahan::aturanDimensi(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bukti_pembayaran.dimensions' => BatasUnggahan::pesanDimensi(),
        ];
    }
}
