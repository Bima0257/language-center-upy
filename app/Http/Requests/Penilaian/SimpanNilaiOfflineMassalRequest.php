<?php

namespace App\Http\Requests\Penilaian;

use App\Models\PendaftaranUjian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class SimpanNilaiOfflineMassalRequest extends FormRequest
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
            'program_tes_id' => ['required', 'uuid', 'exists:program_tes,id'],
            'nilai' => ['required', 'array', 'min:1', 'max:100'],
            'nilai.*' => ['required', 'array', 'min:1'],
            'nilai.*.*' => ['required', 'numeric', 'min:0', 'max:1000'],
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

            $nilai = $this->input('nilai');

            if (! is_array($nilai) || $nilai === []) {
                return;
            }

            $ids = array_keys($nilai);

            foreach ($ids as $id) {
                if (! is_string($id) || ! Str::isUuid($id)) {
                    $validator->errors()->add('nilai', 'Format data peserta tidak valid.');

                    return;
                }
            }

            if (PendaftaranUjian::query()->whereIn('id', $ids)->count() !== count($ids)) {
                $validator->errors()->add('nilai', 'Terdapat data pendaftaran peserta yang tidak ditemukan.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'program_tes_id.required' => 'Program tes wajib dipilih.',
            'nilai.required' => 'Isi minimal satu peserta untuk disimpan.',
            'nilai.array' => 'Format nilai massal tidak valid.',
            'nilai.min' => 'Isi minimal satu peserta untuk disimpan.',
            'nilai.max' => 'Maksimal 100 peserta per simpan massal.',
            'nilai.*.required' => 'Data peserta tidak lengkap.',
            'nilai.*.array' => 'Data nilai peserta tidak valid.',
            'nilai.*.min' => 'Setiap peserta wajib memiliki nilai section.',
            'nilai.*.*.required' => 'Nilai section wajib diisi.',
            'nilai.*.*.numeric' => 'Nilai section harus berupa angka.',
            'nilai.*.*.min' => 'Nilai section tidak boleh negatif.',
            'nilai.*.*.max' => 'Nilai section terlalu besar.',
        ];
    }
}
