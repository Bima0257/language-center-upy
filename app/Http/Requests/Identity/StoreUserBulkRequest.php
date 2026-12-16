<?php

namespace App\Http\Requests\Identity;

use App\Enums\JenisKelamin;
use App\Enums\JenisPeserta;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class StoreUserBulkRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $users = $this->input('users');

        if (! is_array($users)) {
            return;
        }

        foreach ($users as $index => $user) {
            if (! is_array($user) || ! is_string($user['email'] ?? null)) {
                continue;
            }

            $users[$index]['email'] = Str::lower(trim($user['email']));
        }

        $this->merge(['users' => $users]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'users' => ['required', 'array', 'min:1', 'max:10'],
            'users.*.name' => ['required', 'string', 'max:100'],
            'users.*.username' => ['required', 'string', 'max:100', 'regex:/^\S+$/u', 'unique:users,username'],
            'users.*.email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'users.*.password' => ['required', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
            'users.*.status' => ['required', 'boolean'],
            'users.*.role_ids' => ['required', 'array', 'min:1'],
            'users.*.role_ids.*' => ['uuid', 'exists:roles,id'],
            'users.*.jenis_peserta' => ['nullable', Rule::enum(JenisPeserta::class)],
            'users.*.jenis_kelamin' => ['nullable', Rule::enum(JenisKelamin::class)],
            'users.*.nomor_identitas' => ['nullable', 'string', 'max:30', Rule::unique('profil_peserta', 'nomor_identitas')],
            'users.*.program_studi_id' => ['nullable', 'uuid', Rule::exists('program_studi', 'id')->where('aktif', true)],
            'users.*.tahun_mulai' => ['nullable', 'integer', 'min:2000', 'max:'.(date('Y') + 1)],
            '_query' => ['nullable', 'array'],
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

            $nomorTerpakai = [];
            $usernameTerpakai = [];
            $emailTerpakai = [];

            foreach ((array) $this->input('users', []) as $index => $user) {
                $username = trim((string) ($user['username'] ?? ''));
                $email = Str::lower(trim((string) ($user['email'] ?? '')));

                if ($username !== '') {
                    if (isset($usernameTerpakai[$username])) {
                        $validator->errors()->add(
                            "users.{$index}.username",
                            'Username duplikat dalam daftar.',
                        );
                    } else {
                        $usernameTerpakai[$username] = true;
                    }
                }

                if ($email !== '') {
                    if (isset($emailTerpakai[$email])) {
                        $validator->errors()->add(
                            "users.{$index}.email",
                            'Email duplikat dalam daftar.',
                        );
                    } else {
                        $emailTerpakai[$email] = true;
                    }
                }

                $roleIds = array_values(array_filter((array) ($user['role_ids'] ?? [])));

                if ($roleIds === []) {
                    continue;
                }

                $adalahPeserta = Role::query()
                    ->whereIn('id', $roleIds)
                    ->where('name', 'peserta')
                    ->exists();

                if (! $adalahPeserta) {
                    continue;
                }

                $jenisPeserta = JenisPeserta::tryFrom((string) ($user['jenis_peserta'] ?? ''))
                    ?? JenisPeserta::MAHASISWA;
                $nomorIdentitas = trim((string) ($user['nomor_identitas'] ?? ''));
                $jenisKelamin = trim((string) ($user['jenis_kelamin'] ?? ''));

                if ($jenisKelamin === '') {
                    $validator->errors()->add(
                        "users.{$index}.jenis_kelamin",
                        'Jenis kelamin wajib dipilih untuk peserta.',
                    );
                }

                if ($nomorIdentitas === '') {
                    $validator->errors()->add(
                        "users.{$index}.nomor_identitas",
                        'Nomor identitas wajib diisi untuk peserta.',
                    );
                } elseif (isset($nomorTerpakai[$nomorIdentitas])) {
                    $validator->errors()->add(
                        "users.{$index}.nomor_identitas",
                        'Nomor identitas duplikat dalam daftar.',
                    );
                } else {
                    $nomorTerpakai[$nomorIdentitas] = true;
                }

                if ($jenisPeserta->memerlukanAkademik() && blank($user['program_studi_id'] ?? null)) {
                    $validator->errors()->add(
                        "users.{$index}.program_studi_id",
                        'Program studi wajib dipilih untuk peserta mahasiswa atau dosen.',
                    );
                }

                if ($jenisPeserta->memerlukanTahun() && blank($user['tahun_mulai'] ?? null)) {
                    $validator->errors()->add(
                        "users.{$index}.tahun_mulai",
                        'Tahun angkatan wajib diisi untuk peserta mahasiswa.',
                    );
                }
            }
        }];
    }
}
