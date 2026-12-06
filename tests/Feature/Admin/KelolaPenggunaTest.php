<?php

namespace Tests\Feature\Admin;

use App\Models\Pengguna;
use App\Models\ProgramStudi;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KelolaPenggunaTest extends TestCase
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

    public function test_daftar_pengguna_tidak_menampilkan_superadmin(): void
    {
        $this->masukSebagai('superadmin');

        $jumlahAdmin = Pengguna::query()
            ->role('admin')
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'superadmin'))
            ->count();

        $this->get(route('admin.identity.users.index'))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Identity/User/Index')
            ->has('users.data', $jumlahAdmin)
            ->where('userCounts.admin', $jumlahAdmin));
    }

    public function test_tab_peserta_menyaring_pengguna_sesuai_role(): void
    {
        $this->masukSebagai('superadmin');

        $jumlahPeserta = Pengguna::query()->role('peserta')->count();

        $this->get(route('admin.identity.users.index', ['tab' => 'peserta']))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Identity/User/Index')
            ->has('users.data', $jumlahPeserta));
    }

    public function test_tab_custom_menampilkan_pengguna_dengan_role_custom(): void
    {
        $this->masukSebagai('superadmin');

        $roleCustom = Role::create(['name' => 'operator', 'guard_name' => 'web']);
        $mahasiswa = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $mahasiswa->syncRoles([$roleCustom]);

        $this->get(route('admin.identity.users.index', ['tab' => 'custom']))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Identity/User/Index')
            ->has('users.data', 1)
            ->where('users.data.0.email', 'peserta@toefl.test'));
    }

    public function test_daftar_pengguna_mendukung_q_per_page_sort_dan_filter_status(): void
    {
        $this->masukSebagai('superadmin');

        $page = $this->get('/admin/identity/users?tab=peserta&q=peserta@toefl.test&f_status=true&per_page=50&sort=name&dir=asc')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(50, $page['props']['users']['per_page']);
        $this->assertTrue(collect($page['props']['users']['data'])->contains(
            fn (array $pengguna): bool => $pengguna['email'] === 'peserta@toefl.test',
        ));
        $this->assertTrue(collect($page['props']['users']['data'])->every(
            fn (array $pengguna): bool => (bool) $pengguna['status'] === true,
        ));
    }

    public function test_admin_biasa_tidak_dapat_mengakses_identity(): void
    {
        $this->masukSebagai('admin');

        $this->get(route('admin.identity.users.index'))->assertForbidden();
    }

    public function test_superadmin_dapat_mengubah_password_pengguna(): void
    {
        $this->masukSebagai('superadmin');
        $mahasiswa = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();

        $this->put(route('admin.identity.users.update', $mahasiswa), [
            'password' => 'Sandi-baru-123',
            'password_confirmation' => 'Sandi-baru-123',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('Sandi-baru-123', $mahasiswa->fresh()->password));
    }

    public function test_superadmin_dapat_membuat_pengguna_dosen(): void
    {
        $this->masukSebagai('superadmin');

        $rolePeserta = Role::findByName('peserta');
        $programStudi = ProgramStudi::where('kode', 'PBI')->firstOrFail();

        $this->post(route('admin.identity.users.store'), [
            'name' => 'Dosen Baru',
            'username' => 'dosen-baru',
            'email' => 'dosen-baru@toefl.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'status' => true,
            'role_ids' => [$rolePeserta->id],
            'jenis_peserta' => 'dosen',
            'nomor_identitas' => 'NIDN-999001',
            'program_studi_id' => $programStudi->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'dosen',
            'nomor_identitas' => 'NIDN-999001',
            'program_studi_id' => $programStudi->id,
        ]);
    }

    public function test_superadmin_dapat_membuat_pengguna_umum_tanpa_program_studi(): void
    {
        $this->masukSebagai('superadmin');

        $rolePeserta = Role::findByName('peserta');

        $this->post(route('admin.identity.users.store'), [
            'name' => 'Peserta Umum Baru',
            'username' => 'umum-baru',
            'email' => 'umum-baru@toefl.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'status' => true,
            'role_ids' => [$rolePeserta->id],
            'jenis_peserta' => 'umum',
            'nomor_identitas' => 'NIK-999001',
            'institusi' => 'Instansi Umum',
        ])->assertRedirect();

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'umum',
            'nomor_identitas' => 'NIK-999001',
            'institusi' => 'Instansi Umum',
        ]);
    }

    public function test_konfirmasi_password_harus_cocok(): void
    {
        $this->masukSebagai('superadmin');
        $mahasiswa = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();

        $this->put(route('admin.identity.users.update', $mahasiswa), [
            'password' => 'Sandi-baru-123',
            'password_confirmation' => 'sandi-lain-456',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $mahasiswa->fresh()->password));
    }

    public function test_superadmin_dapat_membuat_pengguna_mahasiswa_dengan_tahun_angkatan(): void
    {
        $this->masukSebagai('superadmin');
        $rolePeserta = Role::findByName('peserta');
        $programStudi = ProgramStudi::where('kode', 'PBI')->firstOrFail();

        $this->post(route('admin.identity.users.store'), [
            'name' => 'Mahasiswa Baru',
            'username' => 'mahasiswa-baru',
            'email' => 'mahasiswa-baru@toefl.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'status' => true,
            'role_ids' => [$rolePeserta->id],
            'jenis_peserta' => 'mahasiswa',
            'nomor_identitas' => 'NIM-999002',
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2023,
        ])->assertRedirect();

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'mahasiswa',
            'nomor_identitas' => 'NIM-999002',
            'tahun_mulai' => 2023,
            'institusi' => null,
        ]);
    }

    public function test_superadmin_tidak_dapat_membuat_peserta_tanpa_nomor_identitas(): void
    {
        $this->masukSebagai('superadmin');
        $rolePeserta = Role::findByName('peserta');
        $programStudi = ProgramStudi::where('kode', 'PBI')->firstOrFail();

        $this->post(route('admin.identity.users.store'), [
            'name' => 'Tanpa Identitas',
            'username' => 'tanpa-identitas',
            'email' => 'tanpa-identitas@toefl.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'status' => true,
            'role_ids' => [$rolePeserta->id],
            'jenis_peserta' => 'mahasiswa',
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2023,
        ])->assertSessionHasErrors('nomor_identitas');

        $this->assertDatabaseMissing('users', ['email' => 'tanpa-identitas@toefl.test']);
    }

    public function test_nomor_identitas_peserta_harus_unik(): void
    {
        $this->masukSebagai('superadmin');
        $rolePeserta = Role::findByName('peserta');
        $programStudi = ProgramStudi::where('kode', 'PBI')->firstOrFail();

        $data = [
            'name' => 'Peserta Unik',
            'username' => 'peserta-unik',
            'email' => 'peserta-unik@toefl.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'status' => true,
            'role_ids' => [$rolePeserta->id],
            'jenis_peserta' => 'mahasiswa',
            'nomor_identitas' => '2200010001',
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2023,
        ];

        $this->post(route('admin.identity.users.store'), $data)->assertSessionHasErrors('nomor_identitas');
    }

    public function test_peserta_umum_tidak_menyimpan_prodi_dan_tahun(): void
    {
        $this->masukSebagai('superadmin');
        $rolePeserta = Role::findByName('peserta');
        $programStudi = ProgramStudi::where('kode', 'PBI')->firstOrFail();

        $this->post(route('admin.identity.users.store'), [
            'name' => 'Umum Dengan Prodi',
            'username' => 'umum-dengan-prodi',
            'email' => 'umum-dengan-prodi@toefl.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'status' => true,
            'role_ids' => [$rolePeserta->id],
            'jenis_peserta' => 'umum',
            'nomor_identitas' => 'NIK-999002',
            'institusi' => 'Instansi Umum',
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2020,
        ])->assertRedirect();

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'umum',
            'nomor_identitas' => 'NIK-999002',
            'institusi' => 'Instansi Umum',
            'fakultas_id' => null,
            'program_studi_id' => null,
            'tahun_mulai' => null,
        ]);
    }

    public function test_peserta_dosen_tidak_menyimpan_tahun(): void
    {
        $this->masukSebagai('superadmin');
        $rolePeserta = Role::findByName('peserta');
        $programStudi = ProgramStudi::where('kode', 'PBI')->firstOrFail();

        $this->post(route('admin.identity.users.store'), [
            'name' => 'Dosen Dengan Tahun',
            'username' => 'dosen-dengan-tahun',
            'email' => 'dosen-dengan-tahun@toefl.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'status' => true,
            'role_ids' => [$rolePeserta->id],
            'jenis_peserta' => 'dosen',
            'nomor_identitas' => 'NIDN-999002',
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2015,
        ])->assertRedirect();

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'dosen',
            'nomor_identitas' => 'NIDN-999002',
            'tahun_mulai' => null,
        ]);
    }

    public function test_daftar_pengguna_memakai_prodi_profil_untuk_peserta(): void
    {
        $this->masukSebagai('superadmin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $programStudi = ProgramStudi::where('kode', 'PBI')->firstOrFail();

        $peserta->programStudis()->detach();

        $page = $this->get('/admin/identity/users?tab=peserta&f_program_studi_id='.$programStudi->id.'&per_page=50')
            ->assertOk()
            ->inertiaPage();

        $baris = collect($page['props']['users']['data'])
            ->firstWhere('email', 'peserta@toefl.test');

        $this->assertNotNull($baris);
        $this->assertSame($programStudi->nama, $baris['program_studi_nama']);
    }

    public function test_user_nonaktif_langsung_dilogout_dari_sesi_aktif(): void
    {
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();

        $this->actingAs($peserta);
        $peserta->update(['status' => false, 'aktif' => false]);

        $this->get('/dasbor')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_perubahan_email_mereset_verifikasi_email(): void
    {
        $this->masukSebagai('superadmin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $peserta->forceFill(['email_verified_at' => now()])->save();

        $this->put(route('admin.identity.users.update', $peserta), [
            'email' => 'peserta-baru@toefl.test',
        ])->assertRedirect();

        $peserta->refresh();

        $this->assertSame('peserta-baru@toefl.test', $peserta->email);
        $this->assertNull($peserta->email_verified_at);
    }

    public function test_daftar_peserta_dapat_disaring_per_jenis_peserta(): void
    {
        $this->masukSebagai('superadmin');

        $page = $this->get('/admin/identity/users?tab=peserta&f_jenis_peserta=dosen&per_page=50')
            ->assertOk()
            ->inertiaPage();

        $baris = collect($page['props']['users']['data']);

        $this->assertTrue($baris->contains(fn (array $user): bool => $user['email'] === 'dosen@toefl.test'));
        $this->assertTrue($baris->every(fn (array $user): bool => $user['jenis_peserta'] === 'dosen'));
    }
}
