<?php

namespace Tests\Feature\Admin;

use App\Models\Faq;
use App\Models\Pengguna;
use App\Models\Permission;
use App\Models\Role;
use App\Modules\Identity\Contracts\IdentityContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeranPenggunaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagai(string $peran): Pengguna
    {
        $pengguna = Pengguna::where('email', $peran.'@toefl.test')->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    public function test_tiga_peran_bawaan_disemai(): void
    {
        $this->assertSame(
            ['admin', 'peserta', 'superadmin'],
            Role::query()->orderBy('name')->pluck('name')->all(),
        );
    }

    public function test_admin_tidak_dapat_mengangkat_pengguna_ke_superadmin(): void
    {
        $this->masukSebagai('admin');
        $mahasiswa = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $superadmin = Role::findByName('superadmin');

        $this->put(route('admin.identity.users.update', $mahasiswa), [
            'role_ids' => [$superadmin->id],
        ])->assertForbidden();

        $this->assertTrue($mahasiswa->fresh()->hasRole('peserta'));
    }

    public function test_superadmin_dapat_memberikan_peran_admin(): void
    {
        $this->masukSebagai('superadmin');
        $mahasiswa = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $adminRole = Role::findByName('admin');

        $this->put(route('admin.identity.users.update', $mahasiswa), [
            'role_ids' => [$adminRole->id],
        ])->assertRedirect();

        $this->assertTrue($mahasiswa->fresh()->hasRole('admin'));
    }

    public function test_superadmin_melewati_middleware_route_permission(): void
    {
        $this->masukSebagai('superadmin');

        Permission::query()->where('name', 'admin.ujian.daftar')->delete();

        $this->get('/admin/ujian')->assertOk();
    }

    public function test_update_role_parsial_mempertahankan_parent_dan_permission(): void
    {
        $this->masukSebagai('superadmin');

        $parent = Role::findByName('admin');
        $permission = Permission::query()
            ->where('name', 'admin.identity.permissions.index')
            ->firstOrFail();

        $this->post(route('admin.identity.roles.store'), [
            'name' => 'operator-parsial',
            'parent_role_ids' => [$parent->id],
            'grant_permission_ids' => [$permission->id],
            'deny_permission_ids' => [],
        ])->assertRedirect();

        $role = Role::query()->where('name', 'operator-parsial')->firstOrFail();

        $this->put(route('admin.identity.roles.update', $role), [
            'name' => 'operator-parsial-baru',
        ])->assertRedirect();

        $role->refresh();

        $this->assertSame('operator-parsial-baru', $role->name);
        $this->assertCount(1, $role->parents);
        $this->assertTrue($role->hasPermissionTo($permission->name));
    }

    public function test_sync_default_role_memberi_permission_baru_ke_role_default(): void
    {
        $identity = app(IdentityContract::class);

        Permission::create([
            'name' => 'admin.report.test',
            'guard_name' => 'web',
            'route_name' => 'admin.report.test',
            'is_system' => true,
        ]);
        Permission::create([
            'name' => 'ujian.test.sync',
            'guard_name' => 'web',
            'route_name' => 'ujian.test.sync',
            'is_system' => true,
        ]);

        $identity->syncDefaultRolePermissions();

        $this->assertTrue(Role::findByName('admin')->hasPermissionTo('admin.report.test'));
        $this->assertTrue(Role::findByName('peserta')->hasPermissionTo('ujian.test.sync'));
    }

    public function test_admin_default_memiliki_cms_penuh_dan_aksi_operasional_terpilih(): void
    {
        $identity = app(IdentityContract::class);
        $admin = Pengguna::where('email', 'admin@toefl.test')->firstOrFail();

        $this->assertTrue($identity->userHasPermission($admin, 'admin.cms.faq.hapus'));
        $this->assertTrue($identity->userHasPermission($admin, 'pustaka-soal.kunci-jawaban'));
        $this->assertTrue($identity->userHasPermission($admin, 'admin.laporan.sesi.ekspor'));
        $this->assertTrue($identity->userHasPermission($admin, 'pengawas.sesi.hentikan'));
    }

    public function test_admin_default_tidak_memiliki_aksi_berisiko_di_luar_cms(): void
    {
        $identity = app(IdentityContract::class);
        $admin = Pengguna::where('email', 'admin@toefl.test')->firstOrFail();

        $this->assertFalse($identity->userHasPermission($admin, 'admin.data-induk.program-tes.hapus'));
        $this->assertFalse($identity->userHasPermission($admin, 'pustaka-soal.hapus-massal'));
        $this->assertFalse($identity->userHasPermission($admin, 'admin.pendaftaran-ujian.buka-hangus'));
        $this->assertFalse($identity->userHasPermission($admin, 'admin.pengaturan.perbarui'));
        $this->assertFalse($identity->userHasPermission($admin, 'admin.pengawasan.sesi.koreksi'));
        $this->assertFalse($identity->userHasPermission($admin, 'admin.sertifikat.cabut'));
        $this->assertFalse($identity->userHasPermission($admin, 'admin.komponen.daftar'));
    }

    public function test_admin_dapat_menghapus_faq_tetapi_tidak_dapat_mengubah_pengaturan(): void
    {
        $this->masukSebagai('admin');
        $faq = Faq::create([
            'pertanyaan' => 'Pertanyaan pengujian',
            'jawaban' => 'Jawaban pengujian',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->delete(route('admin.cms.faq.hapus', $faq))
            ->assertRedirect();

        $this->assertDatabaseMissing('faq', ['id' => $faq->id]);

        $this->patch(route('admin.pengaturan.perbarui'), [])
            ->assertForbidden();
    }
}
