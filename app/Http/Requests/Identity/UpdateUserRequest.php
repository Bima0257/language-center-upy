<?php

namespace App\Http\Requests\Identity;

use App\Enums\JenisKelamin;
use App\Enums\JenisPeserta;
use App\Models\Pengguna;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => Str::lower(trim($email))]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Pengguna|null $pengguna */
        $pengguna = $this->route('pengguna');
        $profil = $pengguna?->profilPeserta;
        $programStudiSaatIni = $profil?->program_studi_id;

        if ($programStudiSaatIni === null) {
            $programStudiSaatIni = $pengguna?->programStudis()->value('program_studi_id');
        }

        $roleIds = $this->input('role_ids');
        $adalahPeserta = is_array($roleIds) && $roleIds !== []
            ? $this->memilihRolePeserta($roleIds)
            : ($pengguna?->hasRole('peserta') ?? false);
        $jenisPeserta = $this->jenisPeserta($profil?->jenis_peserta);
        $memerlukanAkademik = $jenisPeserta->memerlukanAkademik();
        $memerlukanTahun = $jenisPeserta->memerlukanTahun();
        $identitasWajib = $adalahPeserta && $profil === null;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'username' => ['sometimes', 'required', 'string', 'max:100', 'regex:/^\S+$/u', Rule::unique('users', 'username')->ignore($pengguna?->id)],
            'email' => ['sometimes', 'required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($pengguna?->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
            'status' => ['sometimes', 'boolean'],
            'role_ids' => ['sometimes', 'array', 'min:1'],
            'role_ids.*' => ['uuid', 'exists:roles,id'],
            'jenis_peserta' => [
                $identitasWajib ? 'required' : 'nullable',
                Rule::enum(JenisPeserta::class),
            ],
            'jenis_kelamin' => [
                Rule::requiredIf($identitasWajib),
                'nullable',
                Rule::enum(JenisKelamin::class),
            ],
            'nomor_identitas' => [
                $identitasWajib ? 'required' : 'nullable',
                'string',
                'max:30',
                Rule::unique('profil_peserta', 'nomor_identitas')->ignore($profil?->id),
            ],
            'program_studi_id' => [
                Rule::requiredIf($adalahPeserta && $memerlukanAkademik && blank($profil?->program_studi_id)),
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
                Rule::requiredIf($adalahPeserta && $memerlukanTahun && blank($profil?->tahun_mulai)),
                'nullable',
                'integer',
                'min:2000',
                'max:'.(date('Y') + 1),
            ],
            '_query' => ['nullable', 'array'],
        ];
    }

    /**
     * @param  array<int, string>  $roleIds
     */
    private function memilihRolePeserta(array $roleIds): bool
    {
        if ($roleIds === []) {
            return false;
        }

        return Role::query()
            ->whereIn('id', $roleIds)
            ->where('name', 'peserta')
            ->exists();
    }

    private function jenisPeserta(?JenisPeserta $jenisSaatIni): JenisPeserta
    {
        $jenis = JenisPeserta::tryFrom((string) $this->input('jenis_peserta'));

        return $jenis ?? $jenisSaatIni ?? JenisPeserta::MAHASISWA;
    }
}
