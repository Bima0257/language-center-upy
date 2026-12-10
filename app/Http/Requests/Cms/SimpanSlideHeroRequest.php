<?php

namespace App\Http\Requests\Cms;

use App\Support\BatasUnggahan;
use Illuminate\Foundation\Http\FormRequest;

class SimpanSlideHeroRequest extends FormRequest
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
            'judul' => ['required', 'string', 'max:120'],
            'subjudul' => ['nullable', 'string', 'max:300'],
            'gambar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.BatasUnggahan::maksKb(),
                BatasUnggahan::aturanDimensi(),
            ],
            'teks_alternatif' => ['nullable', 'string', 'max:150'],
            'label_cta' => ['nullable', 'string', 'max:40', 'required_with:url_cta'],
            'url_cta' => [
                'nullable',
                'string',
                'max:2048',
                'required_with:label_cta',
                $this->validasiUrlCta(),
            ],
            'aktif' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul slide wajib diisi.',
            'judul.max' => 'Judul slide maksimal 120 karakter.',
            'subjudul.max' => 'Subjudul maksimal 300 karakter.',
            'gambar.image' => 'File harus berupa gambar.',
            'gambar.mimes' => 'Gambar harus berformat JPG, PNG, atau WebP.',
            'gambar.max' => 'Ukuran gambar maksimal '.round(BatasUnggahan::maksKb() / 1024, 1).'MB.',
            'gambar.dimensions' => BatasUnggahan::pesanDimensi(),
            'teks_alternatif.max' => 'Teks alternatif maksimal 150 karakter.',
            'label_cta.max' => 'Label CTA maksimal 40 karakter.',
            'label_cta.required_with' => 'Label CTA wajib diisi jika URL CTA diisi.',
            'url_cta.required_with' => 'URL CTA wajib diisi jika label CTA diisi.',
            'url_cta.max' => 'URL CTA maksimal 2048 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'judul' => 'judul',
            'subjudul' => 'subjudul',
            'gambar' => 'gambar',
            'teks_alternatif' => 'teks alternatif',
            'label_cta' => 'label CTA',
            'url_cta' => 'URL CTA',
            'aktif' => 'status aktif',
        ];
    }

    private function validasiUrlCta(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (blank($value)) {
                return;
            }

            if (str_starts_with($value, '#')) {
                return;
            }

            if (str_starts_with($value, '/')) {
                if (str_starts_with($value, '//') || str_starts_with($value, '/\\')) {
                    $fail('URL CTA tidak boleh berupa protocol-relative URL.');
                }

                return;
            }

            $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

            if (in_array($scheme, ['http', 'https'], true)
                && filter_var($value, FILTER_VALIDATE_URL) !== false) {
                return;
            }

            $fail('URL CTA harus berupa path internal yang diawali /, anchor #, atau URL http/https.');
        };
    }
}
