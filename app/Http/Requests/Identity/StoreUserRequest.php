<?php

namespace App\Http\Requests\Identity;

use App\Enums\JenisPeserta;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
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
        $adalahPeserta = $this->memilihRolePeserta((array) $this->input('role_ids', []));
        $jenisPeserta = $adalahPeserta ? $this->jenisPeserta() : null;
        $memerlukanAkademik = $jenisPeserta?->memerlukanAkademik() ?? false;
        $memerlukanInstitusi = $jenisPeserta?->memerlukanInstitusi() ?? false;
        $memerlukanTahun = $jenisPeserta?->memerlukanTahun() ?? false;

        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100', 'regex:/^\S+$/u', 'unique:users,username'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
            'status' => ['required', 'boolean'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['uuid', 'exists:roles,id'],
            'jenis_peserta' => [$adalahPeserta ? 'required' : 'nullable', Rule::enum(JenisPeserta::class)],
            'nomor_identitas' => [
                $adalahPeserta ? 'required' : 'nullable',
                'string',
                'max:30',
                Rule::unique('profil_peserta', 'nomor_identitas'),
            ],
            'institusi' => [
                Rule::requiredIf($adalahPeserta && $memerlukanInstitusi),
                'nullable',
                'string',
                'max:150',
            ],
            'program_studi_id' => [
                Rule::requiredIf($adalahPeserta && $memerlukanAkademik),
                'nullable',
                'uuid',
                Rule::exists('program_studi', 'id')->where('aktif', true),
            ],
            'tahun_mulai' => [
                Rule::requiredIf($adalahPeserta && $memerlukanTahun),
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

    private function jenisPeserta(): JenisPeserta
    {
        return JenisPeserta::tryFrom((string) $this->input('jenis_peserta')) ?? JenisPeserta::MAHASISWA;
    }
}
