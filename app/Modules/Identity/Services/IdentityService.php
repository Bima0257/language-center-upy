<?php

namespace App\Modules\Identity\Services;

use App\Enums\JenisKelamin;
use App\Enums\JenisPeserta;
use App\Exceptions\PesanPenggunaException;
use App\Models\Pengguna;
use App\Models\Permission;
use App\Models\PermissionCategory;
use App\Models\ProgramStudi;
use App\Models\Role;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\Pengguna\Repositories\Contracts\PenggunaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class IdentityService implements IdentityContract
{
    private const PER_PAGE = [10, 25, 50, 100];

    private const USER_SORTS = ['name', 'username', 'email', 'status', 'last_login'];

    private const ROLE_SORTS = ['name', 'users_count', 'is_system', 'is_default'];

    private const CATEGORY_SORTS = ['module', 'name', 'code', 'permissions_count', 'is_system'];

    /**
     * @var array<int, string>
     */
    private const ADMIN_DEFAULT_RESTRICTED_ROUTE_NAMES = [
        'admin.komponen.daftar',
        'admin.pendaftaran-ujian.bulk-setujui-semua',
        'admin.pendaftaran-ujian.bulk-tolak-semua',
        'admin.pendaftaran-ujian.buka-hangus',
        'admin.pengawasan.sesi.koreksi',
        'admin.sertifikat.cabut',
    ];

    /** @var array<string, array<int, string>> */
    private array $roleBranchCache = [];

    public function __construct(
        private PermissionScanner $permissionScanner,
        private PenggunaRepositoryInterface $penggunaRepo,
    ) {}

    public function listUsersPaginated(array $params): LengthAwarePaginator
    {
        return $this->buildUsersQuery($params)
            ->paginate($this->perPage($params))
            ->withQueryString()
            ->through(fn (Pengguna $pengguna): array => $this->mapUser($pengguna));
    }

    public function countUsersByTab(array $params): array
    {
        return [
            'admin' => $this->buildUsersQuery($params, 'admin')->count(),
            'peserta' => $this->buildUsersQuery($params, 'peserta')->count(),
            'custom' => $this->buildUsersQuery($params, 'custom')->count(),
        ];
    }

    public function findUserPage(string $userId, array $params): ?int
    {
        $query = $this->buildUsersQuery($params)
            ->select('users.id')
            ->selectRaw(sprintf(
                'ROW_NUMBER() OVER (ORDER BY %s %s, users.name asc, users.id asc) as row_number',
                $this->userSortColumn($params),
                $this->direction($params),
            ));

        $rowNumber = DB::query()
            ->fromSub($query, 'ranked_users')
            ->where('id', $userId)
            ->value('row_number');

        if ($rowNumber === null) {
            return null;
        }

        return (int) ceil((int) $rowNumber / $this->perPage($params));
    }

    public function listRoleOptions(): array
    {
        return Role::query()
            ->where('name', '!=', 'superadmin')
            ->with('parents:id')
            ->orderBy('name')
            ->get(['id', 'name', 'is_default', 'is_system'])
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'is_default' => $role->is_default,
                'is_system' => $role->is_system,
                'parent_ids' => $role->parents->pluck('id')->all(),
            ])
            ->all();
    }

    public function listProgramStudiOptions(): array
    {
        return ProgramStudi::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['id', 'nama'])
            ->map(fn (ProgramStudi $programStudi): array => [
                'value' => $programStudi->id,
                'label' => $programStudi->nama,
            ])
            ->all();
    }

    public function createUser(array $data, bool $catatAktivitas = true): Pengguna
    {
        if (is_string($data['email'] ?? null)) {
            $data['email'] = Str::lower(trim($data['email']));
        }

        $roles = $this->rolesFromIds($data['role_ids'] ?? []);
        $this->guardRoleSelection($roles);

        $status = (bool) ($data['status'] ?? true);
        $jenisPeserta = JenisPeserta::tryFrom((string) ($data['jenis_peserta'] ?? '')) ?? JenisPeserta::MAHASISWA;
        $jenisKelamin = JenisKelamin::tryFrom((string) ($data['jenis_kelamin'] ?? ''));
        $memerlukanAkademik = $jenisPeserta->memerlukanAkademik();
        $programStudiId = $data['program_studi_id'] ?? null;
        $memilikiRolePeserta = $roles->contains('name', 'peserta');

        if ($memilikiRolePeserta && $jenisKelamin === null) {
            throw new PesanPenggunaException('Jenis kelamin wajib dipilih untuk peserta.');
        }

        if ($memilikiRolePeserta && blank($data['nomor_identitas'] ?? null)) {
            throw new PesanPenggunaException('Nomor identitas wajib diisi untuk peserta.');
        }

        if ($memilikiRolePeserta && $memerlukanAkademik && blank($programStudiId)) {
            throw new PesanPenggunaException('Program studi wajib dipilih untuk peserta mahasiswa atau dosen.');
        }

        if ($memilikiRolePeserta && $jenisPeserta->memerlukanTahun() && blank($data['tahun_mulai'] ?? null)) {
            throw new PesanPenggunaException('Tahun angkatan wajib diisi untuk peserta mahasiswa.');
        }

        $programStudi = $programStudiId !== null
            ? ProgramStudi::query()->find($programStudiId)
            : null;

        return DB::transaction(function () use ($data, $roles, $status, $jenisPeserta, $jenisKelamin, $programStudi, $memilikiRolePeserta, $memerlukanAkademik, $catatAktivitas): Pengguna {
            $pengguna = Pengguna::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'status' => $status,
                'aktif' => $status,
                'email_verified_at' => now(),
            ]);

            $pengguna->syncRoles($roles->pluck('name')->all());
            $this->syncUserProgramStudi(
                $pengguna,
                $memilikiRolePeserta
                    ? ($memerlukanAkademik ? $programStudi?->id : null)
                    : $programStudi?->id,
            );

            if ($memilikiRolePeserta) {
                $this->penggunaRepo->buatProfilPeserta($pengguna, [
                    'jenis_peserta' => $jenisPeserta->value,
                    'jenis_kelamin' => $jenisKelamin->value,
                    'nomor_identitas' => $data['nomor_identitas'] ?? null,
                    'fakultas_id' => $memerlukanAkademik ? $programStudi?->fakultas_id : null,
                    'program_studi_id' => $memerlukanAkademik ? $programStudi?->id : null,
                    'tahun_mulai' => $jenisPeserta->memerlukanTahun() ? ($data['tahun_mulai'] ?? null) : null,
                ]);
            }

            $pengguna = $pengguna->fresh(['roles', 'programStudis', 'profilPeserta']);

            if ($catatAktivitas) {
                activity()
                    ->performedOn($pengguna)
                    ->event('created')
                    ->withProperties([
                        'name' => $pengguna->name,
                        'email' => $pengguna->email,
                        'roles' => $roles->pluck('name')->all(),
                        'status' => $status,
                    ])
                    ->log('Pengguna dibuat');
            }

            return $pengguna;
        });
    }

    public function createUserBulk(array $users): int
    {
        return DB::transaction(function () use ($users): int {
            foreach ($users as $index => $user) {
                try {
                    $this->createUser($user, false);
                } catch (ValidationException $exception) {
                    throw new PesanPenggunaException(
                        'Baris '.($index + 1).': '.$exception->validator->errors()->first(),
                        previous: $exception,
                    );
                } catch (PesanPenggunaException $exception) {
                    throw new PesanPenggunaException(
                        'Baris '.($index + 1).': '.$exception->pesanPengguna,
                        previous: $exception,
                    );
                } catch (\Throwable $exception) {
                    report($exception);

                    throw new PesanPenggunaException(
                        'Baris '.($index + 1).': gagal diproses. Silakan periksa data.',
                        previous: $exception,
                    );
                }
            }

            activity()
                ->event('created')
                ->withProperties(['jumlah' => count($users)])
                ->log('Pengguna massal dibuat');

            return count($users);
        });
    }

    public function updateUser(Pengguna $pengguna, array $data): Pengguna
    {
        if (is_string($data['email'] ?? null)) {
            $data['email'] = Str::lower(trim($data['email']));
        }

        if ($pengguna->hasRole('superadmin')) {
            throw new PesanPenggunaException('Akun superadmin tidak dapat diubah dari pengelolaan pengguna.');
        }

        $roles = array_key_exists('role_ids', $data)
            ? $this->rolesFromIds($data['role_ids'])
            : null;

        if ($roles !== null) {
            $this->guardRoleSelection($roles);
        }

        return DB::transaction(function () use ($pengguna, $data, $roles): Pengguna {
            $status = array_key_exists('status', $data) ? (bool) $data['status'] : $pengguna->status;
            $emailBerubah = array_key_exists('email', $data) && $data['email'] !== $pengguna->email;
            $passwordBerubah = filled($data['password'] ?? null);

            $payload = [
                'name' => $data['name'] ?? $pengguna->name,
                'username' => $data['username'] ?? $pengguna->username,
                'email' => $data['email'] ?? $pengguna->email,
                'status' => $status,
                'aktif' => $status,
            ];

            if ($emailBerubah) {
                $payload['email_verified_at'] = null;
            }

            if ($passwordBerubah) {
                $payload['password'] = $data['password'];
            }

            $pengguna->update($payload);

            if ($passwordBerubah) {
                $pengguna->rotasiVersiSesi();
            }

            if ($roles !== null) {
                $pengguna->syncRoles($roles->pluck('name')->all());
            }

            $memilikiRolePeserta = $roles?->contains('name', 'peserta') ?? $pengguna->hasRole('peserta');
            $profil = $pengguna->loadMissing('profilPeserta')->profilPeserta;
            $jenisDariRequest = JenisPeserta::tryFrom((string) ($data['jenis_peserta'] ?? ''));
            $jenisPeserta = $jenisDariRequest
                ?? ($profil !== null ? $profil->jenis_peserta : JenisPeserta::MAHASISWA);
            $jenisKelamin = $profil?->jenis_kelamin;

            if (array_key_exists('jenis_kelamin', $data)) {
                $jenisKelamin = JenisKelamin::tryFrom((string) ($data['jenis_kelamin'] ?? ''));
            }

            $memerlukanAkademik = $jenisPeserta->memerlukanAkademik();
            $programStudiId = array_key_exists('program_studi_id', $data)
                ? $data['program_studi_id']
                : $profil?->program_studi_id;
            $programStudi = $programStudiId !== null
                ? ProgramStudi::query()->find($programStudiId)
                : null;

            if ($memilikiRolePeserta) {
                $nomorIdentitas = array_key_exists('nomor_identitas', $data)
                    ? $data['nomor_identitas']
                    : $profil?->nomor_identitas;
                $tahunMulai = array_key_exists('tahun_mulai', $data)
                    ? $data['tahun_mulai']
                    : $profil?->tahun_mulai;

                if ($profil === null && $jenisKelamin === null) {
                    throw new PesanPenggunaException('Jenis kelamin wajib dipilih untuk peserta.');
                }

                if (array_key_exists('jenis_kelamin', $data) && $jenisKelamin === null) {
                    throw new PesanPenggunaException('Jenis kelamin wajib dipilih untuk peserta.');
                }

                if (blank($nomorIdentitas)) {
                    throw new PesanPenggunaException('Nomor identitas wajib diisi untuk peserta.');
                }

                if ($memerlukanAkademik && blank($programStudiId)) {
                    throw new PesanPenggunaException('Program studi wajib dipilih untuk peserta mahasiswa atau dosen.');
                }

                if ($jenisPeserta->memerlukanTahun() && blank($tahunMulai)) {
                    throw new PesanPenggunaException('Tahun angkatan wajib diisi untuk peserta mahasiswa.');
                }

                $dataProfil = [
                    'jenis_peserta' => $jenisPeserta->value,
                    'jenis_kelamin' => $jenisKelamin?->value,
                    'nomor_identitas' => $nomorIdentitas,
                    'fakultas_id' => $memerlukanAkademik ? $programStudi?->fakultas_id : null,
                    'program_studi_id' => $memerlukanAkademik ? $programStudi?->id : null,
                    'tahun_mulai' => $jenisPeserta->memerlukanTahun() ? $tahunMulai : null,
                ];

                if ($profil === null) {
                    $this->penggunaRepo->buatProfilPeserta($pengguna, $dataProfil);
                } else {
                    $this->penggunaRepo->perbaruiProfilPeserta($pengguna, $dataProfil);
                }

                $this->syncUserProgramStudi($pengguna, $memerlukanAkademik ? $programStudi?->id : null);
            } elseif (array_key_exists('program_studi_id', $data)) {
                $this->syncUserProgramStudi($pengguna, $data['program_studi_id']);
            }

            $pengguna = $pengguna->fresh(['roles', 'programStudis', 'profilPeserta']);

            activity()
                ->performedOn($pengguna)
                ->event('updated')
                ->withProperties([
                    'changed_fields' => array_values(array_diff(array_keys($data), ['_query'])),
                    'roles' => $pengguna->getRoleNames()->all(),
                    'status' => $pengguna->status,
                ])
                ->log('Pengguna diperbarui');

            return $pengguna;
        });
    }

    public function deleteUser(Pengguna $pengguna): void
    {
        if (auth()->id() === $pengguna->id) {
            throw new PesanPenggunaException('Anda tidak dapat menghapus akun sendiri.');
        }

        if ($pengguna->hasRole('superadmin')) {
            throw new PesanPenggunaException('Akun superadmin tidak dapat dihapus.');
        }

        if ($pengguna->sesiUjian()->exists() || $pengguna->pendaftaranUjian()->exists()) {
            throw new PesanPenggunaException('Pengguna tidak dapat dihapus karena memiliki riwayat ujian.');
        }

        DB::transaction(function () use ($pengguna): void {
            activity()
                ->performedOn($pengguna)
                ->event('deleted')
                ->withProperties([
                    'name' => $pengguna->name,
                    'email' => $pengguna->email,
                    'roles' => $pengguna->getRoleNames()->all(),
                ])
                ->log('Pengguna dihapus');

            $pengguna->roles()->detach();
            $pengguna->programStudis()->detach();
            $pengguna->delete();
        });
    }

    public function listRolesPaginated(array $params): LengthAwarePaginator
    {
        $graph = $this->muatGrafRole();

        return $this->buildRolesQuery($params)
            ->paginate($this->perPage($params))
            ->withQueryString()
            ->through(fn (Role $role): array => $this->mapRole($role, $graph));
    }

    public function countRolesByTab(array $params): array
    {
        return [
            'default' => $this->buildRolesQuery($params, 'default')->count(),
            'system' => $this->buildRolesQuery($params, 'system')->count(),
            'custom' => $this->buildRolesQuery($params, 'custom')->count(),
        ];
    }

    public function findRolePage(string $roleId, array $params): ?int
    {
        $query = $this->buildRolesQuery($params)
            ->select('roles.id')
            ->selectRaw(sprintf(
                'ROW_NUMBER() OVER (ORDER BY %s %s, roles.name asc, roles.id asc) as row_number',
                $this->roleSortColumn($params),
                $this->direction($params),
            ));

        $rowNumber = DB::query()
            ->fromSub($query, 'ranked_roles')
            ->where('id', $roleId)
            ->value('row_number');

        return $rowNumber === null ? null : (int) ceil((int) $rowNumber / $this->perPage($params));
    }

    public function listRolesForForm(): array
    {
        $graph = $this->muatGrafRole();

        return Role::query()
            ->where('name', '!=', 'superadmin')
            ->where('name', '!=', 'peserta')
            ->with('parents:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'is_default', 'is_system'])
            ->map(function (Role $role) use ($graph): array {
                $izin = $this->hitungIzinRole($role, $graph);

                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'is_default' => $role->is_default,
                    'is_system' => $role->is_system,
                    'parent_ids' => $role->parents->pluck('id')->all(),
                    'effective_permission_ids' => $izin['effective_ids'],
                ];
            })
            ->all();
    }

    public function listPermissionCategoriesForForm(): array
    {
        return PermissionCategory::query()
            ->with(['permissions' => fn ($query) => $query->orderBy('name')])
            ->orderBy('module')
            ->orderBy('name')
            ->get()
            ->map(fn (PermissionCategory $category): array => [
                'id' => $category->id,
                'code' => $category->code,
                'module' => $category->module,
                'name' => $category->name,
                'is_system' => $category->is_system,
                'permissions_count' => $category->permissions->count(),
                'permissions' => $category->permissions->map(fn (Permission $permission): array => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'route_name' => $permission->route_name,
                    'action' => $permission->action,
                    'category_assignment_source' => $permission->category_assignment_source,
                ])->all(),
            ])
            ->all();
    }

    public function getRoleForm(Role $role): array
    {
        $graph = $this->muatGrafRole();

        return [
            'role' => $this->mapRole($role->load(['parents', 'permissions', 'deniedPermissions']), $graph),
            'roles' => $this->listRolesForForm(),
            'permissionCategories' => $this->listPermissionCategoriesForForm(),
        ];
    }

    public function createRole(array $data): Role
    {
        $name = Str::slug((string) $data['name'], '-');

        if ($name === '') {
            throw new PesanPenggunaException('Nama role tidak valid.');
        }

        if (Role::query()->where('name', $name)->exists()) {
            throw new PesanPenggunaException('Nama role sudah digunakan.');
        }

        $parentIds = $data['parent_role_ids'] ?? [];

        if ($parentIds === []) {
            throw new PesanPenggunaException('Role harus memiliki minimal satu parent.');
        }

        return DB::transaction(function () use ($name, $data, $parentIds): Role {
            $role = Role::query()->create([
                'name' => $name,
                'guard_name' => 'web',
                'is_system' => false,
                'is_default' => false,
            ]);

            $this->syncRoleAccess($role, $parentIds, $data);

            $role = $role->fresh(['parents', 'permissions', 'deniedPermissions']);

            activity()
                ->performedOn($role)
                ->event('created')
                ->withProperties([
                    'name' => $role->name,
                    'parents' => $role->parents->pluck('name')->all(),
                ])
                ->log('Role dibuat');

            return $role;
        });
    }

    public function updateRole(Role $role, array $data): Role
    {
        if ($role->name === 'superadmin') {
            throw new PesanPenggunaException('Role superadmin tidak dapat diubah.');
        }

        return DB::transaction(function () use ($role, $data): Role {
            if (! $role->is_default) {
                $name = Str::slug((string) ($data['name'] ?? $role->name), '-');

                if ($name === '') {
                    throw new PesanPenggunaException('Nama role tidak valid.');
                }

                if (Role::query()->where('name', $name)->where('id', '!=', $role->id)->exists()) {
                    throw new PesanPenggunaException('Nama role sudah digunakan.');
                }

                $role->name = $name;
                $role->save();
            }

            $parentIds = $role->is_default
                ? $role->parents()->pluck('roles.id')->all()
                : (array_key_exists('parent_role_ids', $data)
                    ? $data['parent_role_ids']
                    : $role->parents()->pluck('roles.id')->all());

            $this->syncRoleAccess($role, $parentIds, $data);

            $role = $role->fresh(['parents', 'permissions', 'deniedPermissions']);

            activity()
                ->performedOn($role)
                ->event('updated')
                ->withProperties([
                    'changed_fields' => array_values(array_diff(array_keys($data), ['_query'])),
                    'name' => $role->name,
                ])
                ->log('Role diperbarui');

            return $role;
        });
    }

    public function deleteRole(Role $role): void
    {
        if ($role->is_default) {
            throw new PesanPenggunaException('Role default tidak dapat dihapus.');
        }

        if ($role->name === 'superadmin') {
            throw new PesanPenggunaException('Role superadmin tidak dapat dihapus.');
        }

        if ($role->users()->exists() || $role->children()->exists()) {
            throw new PesanPenggunaException('Role masih digunakan pengguna atau memiliki role turunan.');
        }

        activity()
            ->performedOn($role)
            ->event('deleted')
            ->withProperties(['name' => $role->name])
            ->log('Role dihapus');

        $role->delete();
    }

    public function scanPermissions(): array
    {
        return $this->permissionScanner->scan();
    }

    public function syncDefaultRolePermissions(): array
    {
        $admin = Role::query()->where('name', 'admin')->first();
        $peserta = Role::query()->where('name', 'peserta')->first();

        if ($admin === null || $peserta === null) {
            return ['admin' => 0, 'peserta' => 0];
        }

        $adminPermissions = Permission::query()
            ->whereNotNull('route_name')
            ->where(function (Builder $query): void {
                $query
                    ->where(function (Builder $query): void {
                        $query->where('route_name', 'like', 'admin.%')
                            ->where('route_name', 'not like', 'admin.identity.%');
                    })
                    ->orWhere('route_name', 'like', 'pengawas.%')
                    ->orWhere('route_name', 'like', 'pustaka-soal.%');
            })
            ->get(['id', 'name', 'route_name']);

        $restrictedAdminPermissions = $adminPermissions
            ->filter(fn (Permission $permission): bool => $this->adminDefaultPermissionIsRestricted(
                $permission->route_name,
            ));

        $adminPermissionNames = $adminPermissions
            ->reject(fn (Permission $permission): bool => $restrictedAdminPermissions->contains('id', $permission->id))
            ->pluck('name')
            ->all();

        $pesertaPermissionNames = Permission::query()
            ->whereNotNull('route_name')
            ->where('route_name', 'like', 'ujian.%')
            ->pluck('name')
            ->all();

        $counts = DB::transaction(function () use (
            $admin,
            $adminPermissionNames,
            $restrictedAdminPermissions,
            $peserta,
            $pesertaPermissionNames,
        ): array {
            $admin->syncPermissions($adminPermissionNames);
            $admin->deniedPermissions()->sync($restrictedAdminPermissions->pluck('id')->all());
            $peserta->syncPermissions($pesertaPermissionNames);

            return [
                'admin' => count($adminPermissionNames),
                'peserta' => count($pesertaPermissionNames),
            ];
        });

        $this->refreshPermissionCache();

        return $counts;
    }

    private function adminDefaultPermissionIsRestricted(?string $routeName): bool
    {
        if ($routeName === null) {
            return false;
        }

        if (
            str_ends_with($routeName, '.hapus')
            && ! str_starts_with($routeName, 'admin.cms.')
        ) {
            return true;
        }

        if ($routeName === 'pustaka-soal.hapus-massal') {
            return true;
        }

        return in_array($routeName, self::ADMIN_DEFAULT_RESTRICTED_ROUTE_NAMES, true);
    }

    public function listPermissionModules(): array
    {
        $categories = PermissionCategory::query()
            ->whereHas('permissions')
            ->withCount('permissions')
            ->get();

        return $categories
            ->groupBy('module')
            ->map(function (Collection $group, string $module): array {
                $systemCount = $group->where('is_system', true)->count();
                $customCount = $group->where('is_system', false)->count();

                return [
                    'module' => $module,
                    'categories_count' => $group->count(),
                    'permissions_count' => (int) $group->sum('permissions_count'),
                    'status' => $systemCount > 0 && $customCount > 0
                        ? 'Campuran'
                        : ($customCount > 0 ? 'Custom' : 'System'),
                ];
            })
            ->sortBy('module')
            ->values()
            ->all();
    }

    public function getPermissionModule(string $module): ?array
    {
        $categories = PermissionCategory::query()
            ->where('module', $module)
            ->whereHas('permissions')
            ->with(['permissions' => fn ($query) => $query->orderBy('name')])
            ->orderBy('name')
            ->get();

        if ($categories->isEmpty()) {
            return null;
        }

        return [
            'module' => $module,
            'categories_count' => $categories->count(),
            'permissions_count' => $categories->sum(fn (PermissionCategory $category): int => $category->permissions->count()),
            'categories' => $categories->map(fn (PermissionCategory $category): array => [
                'id' => $category->id,
                'code' => $category->code,
                'module' => $category->module,
                'name' => $category->name,
                'is_system' => $category->is_system,
                'permissions_count' => $category->permissions->count(),
                'permissions' => $category->permissions->map(fn (Permission $permission): array => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'route_name' => $permission->route_name,
                    'action' => $permission->action,
                    'category_assignment_source' => $permission->category_assignment_source,
                ])->all(),
            ])->all(),
        ];
    }

    public function listPermissionCategoriesPaginated(array $params): LengthAwarePaginator
    {
        return $this->buildCategoriesQuery($params)
            ->paginate($this->perPage($params))
            ->withQueryString()
            ->through(fn (PermissionCategory $category): array => [
                'id' => $category->id,
                'code' => $category->code,
                'module' => $category->module,
                'name' => $category->name,
                'is_system' => $category->is_system,
                'permissions_count' => $category->permissions_count,
                'permissions' => $category->permissions->map(fn (Permission $permission): array => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'route_name' => $permission->route_name,
                    'action' => $permission->action,
                    'category_assignment_source' => $permission->category_assignment_source,
                ])->all(),
            ]);
    }

    public function findPermissionCategoryPage(string $categoryId, array $params): ?int
    {
        $query = $this->buildCategoriesQuery($params)
            ->select('permission_categories.id')
            ->selectRaw(sprintf(
                'ROW_NUMBER() OVER (ORDER BY %s %s, permission_categories.name asc, permission_categories.id asc) as row_number',
                $this->categorySortColumn($params),
                $this->direction($params),
            ));

        $rowNumber = DB::query()
            ->fromSub($query, 'ranked_categories')
            ->where('id', $categoryId)
            ->value('row_number');

        return $rowNumber === null ? null : (int) ceil((int) $rowNumber / $this->perPage($params));
    }

    public function updatePermissionCategory(PermissionCategory $category, array $data): PermissionCategory
    {
        $uncategorized = $this->uncategorizedCategory();
        $permissionIds = $data['permission_ids'] ?? null;

        if ($category->code === 'uncategorized' && is_array($permissionIds) && $permissionIds !== []) {
            throw new PesanPenggunaException('Kategori uncategorized tidak dapat menerima permission langsung.');
        }

        return DB::transaction(function () use ($category, $data, $uncategorized, $permissionIds): PermissionCategory {
            $category->update([
                'name' => $data['name'] ?? $category->name,
                'module' => $data['module'] ?? $category->module,
            ]);

            if (is_array($permissionIds) && $category->code !== 'uncategorized') {
                Permission::query()
                    ->where('permission_category_id', $category->id)
                    ->whereNotIn('id', $permissionIds)
                    ->update([
                        'permission_category_id' => $uncategorized->id,
                        'category_assignment_source' => 'manual',
                    ]);

                Permission::query()
                    ->whereIn('id', $permissionIds)
                    ->where('permission_category_id', $uncategorized->id)
                    ->update([
                        'permission_category_id' => $category->id,
                        'category_assignment_source' => 'manual',
                    ]);
            }

            return $category->fresh('permissions');
        });
    }

    public function assignPermission(PermissionCategory $category, Permission $permission): Permission
    {
        if ($category->code === 'uncategorized') {
            throw new PesanPenggunaException('Permission tidak dapat di-assign ke uncategorized.');
        }

        $permission->update([
            'permission_category_id' => $category->id,
            'category_assignment_source' => 'manual',
        ]);

        return $permission->fresh();
    }

    public function unassignPermission(Permission $permission): Permission
    {
        $permission->update([
            'permission_category_id' => $this->uncategorizedCategory()->id,
            'category_assignment_source' => 'manual',
        ]);

        return $permission->fresh();
    }

    public function resetPermissionCategory(Permission $permission): Permission
    {
        $data = $this->permissionScanner->categoryData((string) $permission->route_name);
        $category = PermissionCategory::firstOrCreate(
            ['code' => $data['code']],
            [
                'name' => $data['name'],
                'module' => $data['module'],
                'is_system' => true,
            ],
        );

        $permission->update([
            'permission_category_id' => $category->id,
            'category_assignment_source' => 'scanner',
        ]);

        return $permission->fresh();
    }

    public function renameModule(string $currentModule, string $newModule): int
    {
        return PermissionCategory::query()
            ->where('module', $currentModule)
            ->update(['module' => $newModule]);
    }

    public function listUncategorizedPermissions(): array
    {
        return $this->uncategorizedCategory()
            ->permissions()
            ->orderBy('name')
            ->get()
            ->map(fn (Permission $permission): array => [
                'id' => $permission->id,
                'name' => $permission->name,
                'route_name' => $permission->route_name,
                'action' => $permission->action,
            ])
            ->all();
    }

    public function effectivePermissionNames(Pengguna $pengguna): array
    {
        if ($pengguna->hasRole('superadmin')) {
            return Permission::query()->pluck('name')->all();
        }

        $names = $pengguna->getDirectPermissions()->pluck('name')->all();

        foreach ($pengguna->roles()->with('permissions')->get() as $role) {
            $names = array_merge($names, $this->effectivePermissions($role)->pluck('name')->all());
        }

        return array_values(array_unique($names));
    }

    public function portalPengguna(Pengguna $pengguna, ?array $namaPermission = null): string
    {
        if ($pengguna->hasAnyRole(['admin', 'superadmin'])) {
            return 'admin';
        }

        if ($pengguna->hasRole('peserta')) {
            return 'peserta';
        }

        $permissions = $namaPermission ?? $this->effectivePermissionNames($pengguna);

        if (collect($permissions)->contains(fn (string $name): bool => str_starts_with($name, 'admin.')
            || str_starts_with($name, 'pengawas.')
            || str_starts_with($name, 'pustaka-soal.'))) {
            return 'admin';
        }

        if (collect($permissions)->contains(fn (string $name): bool => str_starts_with($name, 'ujian.'))) {
            return 'peserta';
        }

        return 'none';
    }

    public function jumlahRole(): int
    {
        return Role::query()->count();
    }

    /**
     * @return Collection<int, Pengguna>
     */
    public function penggunaDenganPermission(string $permission): Collection
    {
        $permissionId = Permission::query()->where('name', $permission)->value('id');

        if ($permissionId === null) {
            return new Collection;
        }

        $graph = $this->muatGrafRole();
        $roleIds = $graph
            ->filter(function (Role $role) use ($permissionId, $graph): bool {
                if ($role->name === 'superadmin') {
                    return true;
                }

                return in_array(
                    $permissionId,
                    $this->hitungIzinRole($role, $graph)['effective_ids'],
                    true,
                );
            })
            ->pluck('id')
            ->all();

        return Pengguna::query()
            ->where('aktif', true)
            ->where(function (Builder $query) use ($permission, $roleIds): void {
                if ($roleIds !== []) {
                    $query->whereHas('roles', fn (Builder $roleQuery) => $roleQuery->whereIn('roles.id', $roleIds));
                }

                $query->orWhereHas('permissions', fn (Builder $permissionQuery) => $permissionQuery->where('name', $permission));
            })
            ->get();
    }

    public function userHasPermission(Pengguna $pengguna, string $permission): bool
    {
        return in_array($permission, $this->effectivePermissionNames($pengguna), true);
    }

    public function userHasRole(Pengguna $pengguna, string $role): bool
    {
        return $pengguna->hasRole($role);
    }

    public function refreshPermissionCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @return Collection<int, Permission>
     */
    public function effectivePermissions(Role $role): Collection
    {
        if ($role->name === 'superadmin') {
            return Permission::query()->get();
        }

        $roles = $this->ancestorRoles($role)->push($role);
        $roles = Role::query()->with('permissions')->whereIn('id', $roles->pluck('id'))->get();

        $permissionIds = $roles
            ->flatMap(fn (Role $currentRole) => $currentRole->permissions->pluck('id'))
            ->unique()
            ->values();

        $denied = DB::table('role_permission_denials')
            ->whereIn('role_id', $roles->pluck('id'))
            ->pluck('permission_id');

        return Permission::query()
            ->whereIn('id', $permissionIds)
            ->whereNotIn('id', $denied)
            ->get();
    }

    /**
     * @return Builder<Pengguna>
     */
    private function buildUsersQuery(array $params, ?string $tab = null): Builder
    {
        $tab = $tab ?? (in_array($params['tab'] ?? null, ['admin', 'peserta', 'custom'], true)
            ? $params['tab']
            : 'admin');
        $search = trim((string) ($params['q'] ?? ''));
        $status = $params['f_status'] ?? null;
        $programStudiId = $params['f_program_studi_id'] ?? null;
        $roleName = $params['f_role_names'] ?? null;
        $jenisPeserta = $params['f_jenis_peserta'] ?? null;

        $query = Pengguna::query()
            ->with([
                'roles:id,name',
                'programStudis:id,nama',
                'profilPeserta:id,pengguna_id,jenis_peserta,jenis_kelamin,nomor_identitas,fakultas_id,program_studi_id,tahun_mulai,identitas_terkunci_pada,lokasi_ktm',
                'profilPeserta.fakultas:id,nama',
                'profilPeserta.programStudi:id,nama',
            ])
            ->whereDoesntHave('roles', fn (Builder $roleQuery) => $roleQuery->where('name', 'superadmin'))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('users.name', 'like', "%{$search}%")
                        ->orWhere('users.username', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%");
                });
            })
            ->when(filled($roleName), fn (Builder $query) => $query->whereHas(
                'roles',
                fn (Builder $roleQuery) => $roleQuery->where('roles.name', $roleName),
            ))
            ->when(in_array((string) $status, ['true', 'false'], true), fn (Builder $query) => $query->where(
                'users.status',
                (string) $status === 'true',
            ))
            ->when(filled($programStudiId), fn (Builder $query) => $query->where(function (Builder $query) use ($programStudiId): void {
                $query->whereHas(
                    'profilPeserta',
                    fn (Builder $profilQuery) => $profilQuery->where('program_studi_id', $programStudiId),
                )->orWhereHas(
                    'programStudis',
                    fn (Builder $programStudiQuery) => $programStudiQuery->where('program_studi_id', $programStudiId),
                );
            }))
            ->when(filled($jenisPeserta), fn (Builder $query) => $query->whereHas(
                'profilPeserta',
                fn (Builder $profilQuery) => $profilQuery->where('jenis_peserta', $jenisPeserta),
            ));

        if ($tab === 'custom') {
            $systemRoleIds = array_merge($this->roleBranchIds('admin'), $this->roleBranchIds('peserta'));
            $query->whereHas('roles', fn (Builder $roleQuery) => $roleQuery->whereNotIn('roles.id', $systemRoleIds));
        } else {
            $roleIds = $this->roleBranchIds($tab);
            $query->when($roleIds === [], fn (Builder $query) => $query->whereRaw('1 = 0'));
            $query->when($roleIds !== [], fn (Builder $query) => $query->whereHas(
                'roles',
                fn (Builder $roleQuery) => $roleQuery->whereIn('roles.id', $roleIds),
            ));
        }

        return $query
            ->orderBy($this->userSortColumn($params), $this->direction($params))
            ->orderBy('users.name')
            ->orderBy('users.id');
    }

    /**
     * @return array<int, string>
     */
    private function roleBranchIds(string $roleName): array
    {
        if (array_key_exists($roleName, $this->roleBranchCache)) {
            return $this->roleBranchCache[$roleName];
        }

        $ids = Role::query()->where('name', $roleName)->pluck('id')->all();
        $frontier = $ids;

        while ($frontier !== []) {
            $children = DB::table('role_parents')
                ->whereIn('parent_role_id', $frontier)
                ->whereNotIn('role_id', $ids)
                ->pluck('role_id')
                ->all();

            if ($children === []) {
                break;
            }

            $ids = array_values(array_unique(array_merge($ids, $children)));
            $frontier = $children;
        }

        return $this->roleBranchCache[$roleName] = $ids;
    }

    /**
     * @param  array<int, string>  $roleIds
     * @return Collection<int, Role>
     */
    private function rolesFromIds(array $roleIds): Collection
    {
        return Role::query()->whereIn('id', $roleIds)->get();
    }

    /**
     * @param  Collection<int, Role>  $roles
     */
    private function guardRoleSelection(Collection $roles): void
    {
        if ($roles->isEmpty()) {
            throw new PesanPenggunaException('Minimal satu role harus dipilih.');
        }

        if ($roles->contains('name', 'superadmin')) {
            throw new PesanPenggunaException('Role superadmin tidak dapat diberikan dari pengelolaan pengguna.');
        }

        if ($roles->contains('name', 'peserta') && $roles->count() > 1) {
            throw new PesanPenggunaException('Role peserta tidak dapat digabung dengan role lain.');
        }
    }

    private function syncUserProgramStudi(Pengguna $pengguna, ?string $programStudiId): void
    {
        $pengguna->programStudis()->sync(
            filled($programStudiId) ? [$programStudiId] : [],
        );
    }

    /**
     * @param  array<string, mixed>  $params
     * @return Builder<Role>
     */
    private function buildRolesQuery(array $params, ?string $tab = null): Builder
    {
        $tab = $tab ?? (in_array($params['tab'] ?? null, ['default', 'system', 'custom'], true)
            ? $params['tab']
            : 'default');
        $search = trim((string) ($params['q'] ?? ''));

        return Role::query()
            ->where('name', '!=', 'superadmin')
            ->withCount('users')
            ->with(['parents:id,name', 'permissions:id,name', 'deniedPermissions:id,name'])
            ->when($search !== '', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
            ->when($tab === 'default', fn (Builder $query) => $query->where('is_default', true))
            ->when($tab === 'system', fn (Builder $query) => $query->where('is_system', true)->where('is_default', false))
            ->when($tab === 'custom', fn (Builder $query) => $query->where('is_system', false)->where('is_default', false))
            ->orderBy($this->roleSortColumn($params), $this->direction($params))
            ->orderBy('roles.name')
            ->orderBy('roles.id');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapUser(Pengguna $pengguna): array
    {
        return [
            'id' => $pengguna->id,
            'name' => $pengguna->name,
            'username' => $pengguna->username,
            'email' => $pengguna->email,
            'status' => (bool) $pengguna->status,
            'last_login' => $pengguna->last_login?->format('Y-m-d H:i'),
            'roles' => $pengguna->roles->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
            ])->all(),
            'role_names' => $pengguna->roles->pluck('name')->all(),
            'jenis_peserta' => $pengguna->profilPeserta?->jenis_peserta?->value,
            'jenis_peserta_label' => $pengguna->profilPeserta?->jenis_peserta?->label(),
            'jenis_kelamin' => $pengguna->profilPeserta?->jenis_kelamin?->value,
            'jenis_kelamin_label' => $pengguna->profilPeserta?->jenis_kelamin?->label(),
            'nomor_identitas' => $pengguna->profilPeserta?->nomor_identitas,
            'fakultas_id' => $pengguna->profilPeserta?->fakultas_id,
            'fakultas_nama' => $pengguna->profilPeserta?->fakultas?->nama,
            'tahun_mulai' => $pengguna->profilPeserta?->tahun_mulai,
            'program_studi_id' => $pengguna->profilPeserta !== null
                ? $pengguna->profilPeserta->program_studi_id
                : $pengguna->programStudis->first()?->id,
            'program_studi_nama' => $pengguna->profilPeserta?->programStudi->nama
                ?? $pengguna->programStudis->first()?->nama,
            'identitas_lengkap' => $pengguna->hasRole('peserta')
                ? $pengguna->profilTerverifikasi()
                : true,
            'identitas_terkunci' => $pengguna->profilPeserta?->identitas_terkunci_pada !== null,
        ];
    }

    /**
     * @param  Collection<int, Role>|null  $graph
     * @return array<string, mixed>
     */
    private function mapRole(Role $role, ?Collection $graph = null): array
    {
        $graph ??= $this->muatGrafRole();
        $izin = $this->hitungIzinRole($role, $graph);

        return [
            'id' => $role->id,
            'name' => $role->name,
            'is_system' => $role->is_system,
            'is_default' => $role->is_default,
            'users_count' => $role->users_count ?? $role->users()->count(),
            'parents' => $role->parents->pluck('name')->all(),
            'parent_ids' => $role->parents->pluck('id')->all(),
            'grant_permission_ids' => $role->permissions->pluck('id')->all(),
            'deny_permission_ids' => $role->deniedPermissions->pluck('id')->all(),
            'inherited_permission_ids' => $izin['inherited_ids'],
            'effective_permission_ids' => $izin['effective_ids'],
            'effective_permissions_count' => count($izin['effective_ids']),
        ];
    }

    /**
     * @return Collection<int, Role>
     */
    private function muatGrafRole(): Collection
    {
        return Role::query()
            ->with(['parents:id,name', 'permissions:id,name', 'deniedPermissions:id'])
            ->get();
    }

    /**
     * @param  Collection<int, Role>  $graph
     * @return array<int, string>
     */
    private function idLeluhurRole(Role $role, Collection $graph): array
    {
        $map = $graph->keyBy('id');
        $roleGraph = $map->get($role->id) ?? $role;
        $visited = [];
        $frontier = $roleGraph->parents->pluck('id')->all();

        while ($frontier !== []) {
            $next = [];

            foreach ($frontier as $parentId) {
                if (isset($visited[$parentId])) {
                    continue;
                }

                $parent = $map->get($parentId);

                if ($parent === null || $parent->name === 'superadmin') {
                    continue;
                }

                $visited[$parentId] = true;
                $next = array_merge($next, $parent->parents->pluck('id')->all());
            }

            $frontier = array_values(array_unique($next));
        }

        return array_keys($visited);
    }

    /**
     * @param  Collection<int, Role>  $graph
     * @return array{ancestor_ids: array<int, string>, inherited_ids: array<int, string>, effective_ids: array<int, string>}
     */
    private function hitungIzinRole(Role $role, Collection $graph): array
    {
        if ($role->name === 'superadmin') {
            return [
                'ancestor_ids' => [],
                'inherited_ids' => [],
                'effective_ids' => Permission::query()->pluck('id')->all(),
            ];
        }

        $map = $graph->keyBy('id');
        $roleGraph = $map->get($role->id) ?? $role;
        $ancestorIds = $this->idLeluhurRole($role, $graph);
        $ancestorRoles = collect($ancestorIds)
            ->map(fn (string $id): ?Role => $map->get($id))
            ->filter()
            ->values();

        $inheritedIds = $ancestorRoles
            ->flatMap(fn (Role $ancestor) => $ancestor->permissions->pluck('id'))
            ->unique()
            ->values()
            ->all();

        $roles = $ancestorRoles->push($roleGraph);

        $permissionIds = $roles
            ->flatMap(fn (Role $currentRole) => $currentRole->permissions->pluck('id'))
            ->unique()
            ->values();

        $deniedIds = $roles
            ->flatMap(fn (Role $currentRole) => $currentRole->deniedPermissions->pluck('id'))
            ->unique()
            ->values();

        return [
            'ancestor_ids' => $ancestorIds,
            'inherited_ids' => $inheritedIds,
            'effective_ids' => $permissionIds->diff($deniedIds)->unique()->values()->all(),
        ];
    }

    /**
     * @param  array<int, string>  $parentIds
     * @param  array<string, mixed>  $data
     */
    private function syncRoleAccess(Role $role, array $parentIds, array $data): void
    {
        $parents = Role::query()->whereIn('id', $parentIds)->get();

        if ($parents->contains('name', 'superadmin')) {
            throw new PesanPenggunaException('Role superadmin tidak dapat digunakan dalam inheritance.');
        }

        if ($parents->contains('name', 'peserta')) {
            throw new PesanPenggunaException('Role peserta tidak dapat digunakan sebagai parent.');
        }

        if (in_array($role->id, $parentIds, true)) {
            throw new PesanPenggunaException('Role tidak boleh menjadi parent bagi dirinya sendiri.');
        }

        foreach ($parents as $parent) {
            if ($this->ancestorRoles($parent)->contains(fn (Role $ancestor): bool => $ancestor->id === $role->id)) {
                throw new PesanPenggunaException('Inheritance role membentuk siklus yang tidak valid.');
            }
        }

        $role->parents()->sync($parentIds);

        if (array_key_exists('grant_permission_ids', $data)) {
            $role->syncPermissions($data['grant_permission_ids'] ?? []);
        }

        if (array_key_exists('deny_permission_ids', $data)) {
            $role->deniedPermissions()->sync($data['deny_permission_ids'] ?? []);
        }
    }

    /**
     * @return Collection<int, Role>
     */
    private function ancestorRoles(Role $role): Collection
    {
        $collected = new Collection;
        $frontier = $role->parents()->get();
        $visited = [];

        while ($frontier->isNotEmpty()) {
            $next = new Collection;

            foreach ($frontier as $parent) {
                if (isset($visited[$parent->id]) || $parent->name === 'superadmin') {
                    continue;
                }

                $visited[$parent->id] = true;
                $collected->push($parent);
                $next = $next->merge($parent->parents()->get());
            }

            $frontier = $next;
        }

        return $collected;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return Builder<PermissionCategory>
     */
    private function buildCategoriesQuery(array $params): Builder
    {
        $search = trim((string) ($params['q'] ?? ''));
        $module = $params['f_module'] ?? null;

        return PermissionCategory::query()
            ->whereHas('permissions')
            ->withCount('permissions')
            ->with(['permissions' => fn ($query) => $query->orderBy('name')])
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $inner) use ($search): void {
                $inner->where('module', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->when(filled($module), fn (Builder $query) => $query->where('module', $module))
            ->orderBy($this->categorySortColumn($params), $this->direction($params))
            ->orderBy('permission_categories.name')
            ->orderBy('permission_categories.id');
    }

    private function uncategorizedCategory(): PermissionCategory
    {
        return PermissionCategory::firstOrCreate(
            ['code' => 'uncategorized'],
            [
                'name' => 'Uncategorized',
                'module' => 'System',
                'is_system' => true,
            ],
        );
    }

    private function perPage(array $params): int
    {
        $perPage = (int) ($params['per_page'] ?? 10);

        return in_array($perPage, self::PER_PAGE, true) ? $perPage : 10;
    }

    private function direction(array $params): string
    {
        return ($params['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
    }

    private function userSortColumn(array $params): string
    {
        $sort = $params['sort'] ?? 'name';

        if (! in_array($sort, self::USER_SORTS, true)) {
            $sort = 'name';
        }

        return 'users.'.$sort;
    }

    private function roleSortColumn(array $params): string
    {
        $sort = $params['sort'] ?? 'name';

        if (! in_array($sort, self::ROLE_SORTS, true)) {
            $sort = 'name';
        }

        return $sort === 'users_count' ? 'users_count' : 'roles.'.$sort;
    }

    private function categorySortColumn(array $params): string
    {
        $sort = $params['sort'] ?? 'module';

        if (! in_array($sort, self::CATEGORY_SORTS, true)) {
            $sort = 'module';
        }

        return $sort === 'permissions_count' ? 'permissions_count' : 'permission_categories.'.$sort;
    }
}
