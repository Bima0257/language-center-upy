<?php

namespace App\Http\Requests\Pengguna;

use App\Enums\JenisPeserta;
use App\Models\Pengguna;
use App\Models\ProfilPeserta;
use App\Models\ProgramStudi;
use App\Support\BatasUnggahan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UnggahIdentitasRequest extends FormRequest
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
        $jenisPeserta = $this->jenisPeserta();
        $profil = $this->profilSaatIni();
        $memerlukanAkademik = $jenisPeserta->memerlukanAkademik();
        $memerlukanTahun = $jenisPeserta->memerlukanTahun();
        $identitasTerkunci = $profil?->identitas_terkunci_pada !== null;

        return [
            'jenis_peserta' => [
                $profil === null ? 'required' : 'nullable',
                Rule::enum(JenisPeserta::class),
            ],
            'nomor_identitas' => [
                $identitasTerkunci ? 'nullable' : 'required',
                'string',
                in_array($jenisPeserta, [JenisPeserta::MAHASISWA, JenisPeserta::DOSEN], true)
                    ? 'digits_between:1,30'
                    : 'max:30',
                Rule::unique('profil_peserta', 'nomor_identitas')->ignore($profil?->id),
            ],
            'institusi' => [
                Rule::requiredIf($jenisPeserta->memerlukanInstitusi()),
                'nullable',
                'string',
                'max:150',
            ],
            'fakultas_id' => [
                Rule::requiredIf($memerlukanAkademik),
                'nullable',
                'uuid',
                Rule::exists('fakultas', 'id')->where('aktif', true),
            ],
            'program_studi_id' => [
                Rule::requiredIf($memerlukanAkademik),
                'nullable',
                'uuid',
                Rule::exists('program_studi', 'id')->where('aktif', true),
            ],
            'tahun_mulai' => [
                Rule::requiredIf($memerlukanTahun),
                'nullable',
                'integer',
                'min:2000',
                'max:'.(date('Y') + 1),
            ],
            'foto' => [
                'nullable',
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
            'foto.dimensions' => BatasUnggahan::pesanDimensi(),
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

    private function profilSaatIni(): ?ProfilPeserta
    {
        /** @var Pengguna|null $pengguna */
        $pengguna = $this->user();

        return $pengguna?->profilPeserta;
    }

    private function jenisPeserta(): JenisPeserta
    {
        $profil = $this->profilSaatIni();

        if ($profil !== null) {
            return $profil->jenis_peserta;
        }

        return JenisPeserta::tryFrom((string) $this->input('jenis_peserta')) ?? JenisPeserta::MAHASISWA;
    }
}
