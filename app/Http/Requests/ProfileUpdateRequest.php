<?php

namespace App\Http\Requests;

use App\Enums\JenisKelamin;
use App\Enums\JenisPeserta;
use App\Models\Pengguna;
use App\Models\ProgramStudi;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => Str::lower(trim($email))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $pengguna = $this->user();
        $profil = $pengguna?->profilPeserta;
        $adalahPeserta = $pengguna?->hasRole('peserta') ?? false;
        $jenisPeserta = $profil?->jenis_peserta;
        $wajibIdentitas = $adalahPeserta && $profil !== null && $profil->identitas_terkunci_pada === null;
        $memerlukanAkademik = $jenisPeserta?->memerlukanAkademik() ?? false;
        $memerlukanTahun = $jenisPeserta?->memerlukanTahun() ?? false;
        $fakultasSaatIni = $profil?->fakultas_id;
        $programStudiSaatIni = $profil?->program_studi_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(Pengguna::class)->ignore($pengguna?->id),
            ],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'jenis_kelamin' => [
                $adalahPeserta && $profil !== null ? 'required' : 'nullable',
                Rule::enum(JenisKelamin::class),
            ],
            'nomor_identitas' => [
                $wajibIdentitas ? 'required' : 'nullable',
                'string',
                in_array($jenisPeserta, [JenisPeserta::MAHASISWA, JenisPeserta::DOSEN], true)
                    ? 'digits_between:1,30'
                    : 'max:30',
                Rule::unique('profil_peserta', 'nomor_identitas')->ignore($profil?->id),
            ],
            'fakultas_id' => [
                Rule::requiredIf($wajibIdentitas && $memerlukanAkademik),
                'nullable',
                'uuid',
                Rule::exists('fakultas', 'id')->where(function ($query) use ($fakultasSaatIni): void {
                    $query->where('aktif', true);

                    if (filled($fakultasSaatIni)) {
                        $query->orWhere('id', $fakultasSaatIni);
                    }
                }),
            ],
            'program_studi_id' => [
                Rule::requiredIf($wajibIdentitas && $memerlukanAkademik),
                'nullable',
                'uuid',
                Rule::exists('program_studi', 'id')->where(function ($query) use ($programStudiSaatIni): void {
                    $query->where('aktif', true);

                    if (filled($programStudiSaatIni)) {
                        $query->orWhere('id', $programStudiSaatIni);
                    }
                }),
            ],
            'tahun_mulai' => [
                Rule::requiredIf($wajibIdentitas && $memerlukanTahun),
                'nullable',
                'integer',
                'min:2000',
                'max:'.(date('Y') + 1),
            ],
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

            $fakultasId = $this->input('fakultas_id');
            $programStudiId = $this->input('program_studi_id');

            if (! filled($fakultasId) || ! filled($programStudiId)) {
                return;
            }

            $programStudiCocok = ProgramStudi::query()
                ->whereKey($programStudiId)
                ->where('fakultas_id', $fakultasId)
                ->exists();

            if (! $programStudiCocok) {
                $validator->errors()->add(
                    'program_studi_id',
                    'Program studi tidak sesuai dengan fakultas yang dipilih.',
                );
            }
        }];
    }
}
