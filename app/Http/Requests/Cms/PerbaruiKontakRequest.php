<?php

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PerbaruiKontakRequest extends FormRequest
{
    private const PLATFORM_SOSIAL_MEDIA = [
        'instagram',
        'facebook',
        'youtube',
        'tiktok',
        'x',
        'linkedin',
        'whatsapp',
        'website',
    ];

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
            'alamat' => ['nullable', 'string', 'max:500'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'jam_operasional' => ['nullable', 'string', 'max:150'],
            'maps_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'maps_embed_url' => [
                'nullable',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (blank($value)) {
                        return;
                    }

                    if (! preg_match('/^https:\/\/(www\.|maps\.)?google\.com\/maps\/embed\?/i', $value)) {
                        $fail('URL embed maps harus berupa URL Google Maps Embed yang valid.');
                    }
                },
            ],
            'sosial_media' => ['nullable', 'array', 'max:10'],
            'sosial_media.*.platform' => [
                'required',
                'string',
                'distinct',
                Rule::in(self::PLATFORM_SOSIAL_MEDIA),
            ],
            'sosial_media.*.url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'aktif' => ['boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (blank($this->alamat) && blank($this->telepon) && blank($this->email)) {
                $validator->errors()->add(
                    'alamat',
                    'Isi minimal salah satu informasi kontak: alamat, telepon, atau email.',
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alamat.max' => 'Alamat maksimal 500 karakter.',
            'telepon.max' => 'Telepon maksimal 30 karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',
            'jam_operasional.max' => 'Jam operasional maksimal 150 karakter.',
            'maps_url.url' => 'URL maps harus berupa URL http atau https.',
            'maps_url.max' => 'URL maps maksimal 2048 karakter.',
            'maps_embed_url.max' => 'URL embed maps maksimal 2048 karakter.',
            'sosial_media.array' => 'Daftar social media tidak valid.',
            'sosial_media.max' => 'Maksimal 10 social media.',
            'sosial_media.*.platform.required' => 'Platform social media wajib dipilih.',
            'sosial_media.*.platform.in' => 'Platform social media tidak valid.',
            'sosial_media.*.platform.distinct' => 'Platform social media tidak boleh duplikat.',
            'sosial_media.*.url.required' => 'URL social media wajib diisi.',
            'sosial_media.*.url.url' => 'URL social media harus berupa URL http atau https.',
            'sosial_media.*.url.max' => 'URL social media maksimal 2048 karakter.',
            'aktif.boolean' => 'Status aktif tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'alamat' => 'alamat',
            'telepon' => 'telepon',
            'email' => 'email',
            'jam_operasional' => 'jam operasional',
            'maps_url' => 'URL maps',
            'maps_embed_url' => 'URL embed maps',
            'sosial_media' => 'social media',
            'sosial_media.*.platform' => 'platform social media',
            'sosial_media.*.url' => 'URL social media',
            'aktif' => 'status aktif',
        ];
    }
}
