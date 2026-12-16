<?php

namespace Tests\Feature\DataInduk;

use App\Models\Fakultas;
use App\Models\Pengguna;
use App\Models\ProfilPeserta;
use App\Models\ProgramStudi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FakultasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagai(string $peran): Pengguna
    {
        $pengguna = Pengguna::where('email', $peran.'@ept.test')->first();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/data-induk/fakultas')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/data-induk/fakultas')->assertForbidden();
    }

    public function test_admin_dapat_mengakses_halaman(): void
    {
        $this->masukSebagai('admin');

        $this->get('/admin/data-induk/fakultas')->assertOk();
    }

    public function test_admin_dapat_mengelola_fakultas(): void
    {
        $this->masukSebagai('admin');

        $this->post('/admin/data-induk/fakultas', [
            'nama' => 'Fakultas Baru',
            'kode' => 'FB',
            'aktif' => true,
        ])->assertRedirect();

        $fakultas = Fakultas::where('nama', 'Fakultas Baru')->firstOrFail();

        $this->assertDatabaseHas('fakultas', [
            'id' => $fakultas->id,
            'kode' => 'FB',
            'aktif' => true,
        ]);

        $this->put("/admin/data-induk/fakultas/{$fakultas->id}", [
            'nama' => 'Fakultas Diperbarui',
            'kode' => 'FD',
            'aktif' => false,
        ])->assertRedirect();

        $this->assertDatabaseHas('fakultas', [
            'id' => $fakultas->id,
            'nama' => 'Fakultas Diperbarui',
            'kode' => 'FD',
            'aktif' => false,
        ]);

        $this->delete("/admin/data-induk/fakultas/{$fakultas->id}")
            ->assertForbidden();

        $this->post('/logout');
        $this->masukSebagai('superadmin');
        $this->delete("/admin/data-induk/fakultas/{$fakultas->id}")->assertRedirect();

        $this->assertDatabaseMissing('fakultas', ['id' => $fakultas->id]);
    }

    public function test_nama_dan_kode_fakultas_duplikat_ditolak(): void
    {
        $this->masukSebagai('admin');
        $fakultas = Fakultas::firstOrFail();

        $this->post('/admin/data-induk/fakultas', [
            'nama' => $fakultas->nama,
            'kode' => 'FBARU',
            'aktif' => true,
        ])->assertSessionHasErrors('nama');

        $this->post('/admin/data-induk/fakultas', [
            'nama' => 'Fakultas Baru',
            'kode' => $fakultas->kode,
            'aktif' => true,
        ])->assertSessionHasErrors('kode');
    }

    public function test_fakultas_dengan_program_studi_tidak_dapat_dihapus(): void
    {
        $this->masukSebagai('superadmin');
        $fakultas = Fakultas::whereHas('programStudi')->firstOrFail();

        $this->delete("/admin/data-induk/fakultas/{$fakultas->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('fakultas', ['id' => $fakultas->id]);
    }

    public function test_fakultas_yang_dipakai_profil_tidak_dapat_dihapus(): void
    {
        $this->masukSebagai('superadmin');

        $fakultas = Fakultas::create([
            'nama' => 'Fakultas Profil Uji',
            'kode' => 'FPU',
            'aktif' => true,
        ]);

        ProfilPeserta::firstOrFail()->update([
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => null,
        ]);

        $this->delete("/admin/data-induk/fakultas/{$fakultas->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('fakultas', ['id' => $fakultas->id]);
    }

    public function test_kode_fakultas_dinormalisasi_ke_huruf_besar(): void
    {
        $this->masukSebagai('admin');

        $this->post('/admin/data-induk/fakultas', [
            'nama' => 'Fakultas Normalisasi',
            'kode' => 'fno',
            'aktif' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('fakultas', [
            'nama' => 'Fakultas Normalisasi',
            'kode' => 'FNO',
        ]);
    }

    public function test_fakultas_dengan_prodi_aktif_tidak_dapat_dinonaktifkan(): void
    {
        $this->masukSebagai('admin');

        $fakultas = Fakultas::create([
            'nama' => 'Fakultas Uji Aktif',
            'kode' => 'FUA',
            'aktif' => true,
        ]);

        ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'nama' => 'Prodi Uji Aktif',
            'kode' => 'PUA',
            'aktif' => true,
        ]);

        $this->put("/admin/data-induk/fakultas/{$fakultas->id}", [
            'nama' => $fakultas->nama,
            'kode' => $fakultas->kode,
            'aktif' => false,
        ])->assertSessionHasErrors('aktif');

        $this->assertDatabaseHas('fakultas', [
            'id' => $fakultas->id,
            'aktif' => true,
        ]);
    }

    public function test_fakultas_dapat_dinonaktifkan_setelah_prodi_nonaktif(): void
    {
        $this->masukSebagai('admin');

        $fakultas = Fakultas::create([
            'nama' => 'Fakultas Uji Nonaktif',
            'kode' => 'FUN',
            'aktif' => true,
        ]);

        ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'nama' => 'Prodi Uji Nonaktif',
            'kode' => 'PUN',
            'aktif' => false,
        ]);

        $this->put("/admin/data-induk/fakultas/{$fakultas->id}", [
            'nama' => $fakultas->nama,
            'kode' => $fakultas->kode,
            'aktif' => false,
        ])->assertRedirect();

        $this->assertDatabaseHas('fakultas', [
            'id' => $fakultas->id,
            'aktif' => false,
        ]);
    }
}
