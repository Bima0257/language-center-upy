<?php

namespace Tests\Feature\Admin\Cms;

use App\Enums\SubjekPesanKontak;
use App\Models\Pengguna;
use App\Models\PesanKontak;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesanKontakTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagai(string $peran): Pengguna
    {
        $pengguna = Pengguna::where('email', $peran.'@ept.test')->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function dataPesan(array $override = []): array
    {
        return [
            'nama' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'subjek' => SubjekPesanKontak::INFORMASI_PROGRAM_TES->value,
            'pesan' => 'Saya ingin bertanya tentang program tes yang tersedia.',
            ...$override,
        ];
    }

    private function buatPesan(array $override = []): PesanKontak
    {
        return PesanKontak::create([
            ...$this->dataPesan(),
            ...$override,
        ]);
    }

    public function test_tamu_diarahkan_ke_login_untuk_halaman_pesan_kontak(): void
    {
        $this->get('/admin/cms/pesan-kontak')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/cms/pesan-kontak')->assertForbidden();
    }

    public function test_tamu_dapat_mengirim_pesan_kontak(): void
    {
        $this->post(route('kontak.kirim'), $this->dataPesan())
            ->assertRedirect()
            ->assertSessionHas('success');

        $pesan = PesanKontak::firstOrFail();

        $this->assertSame('Budi Santoso', $pesan->nama);
        $this->assertSame('budi@example.com', $pesan->email);
        $this->assertSame(SubjekPesanKontak::INFORMASI_PROGRAM_TES, $pesan->subjek);
        $this->assertNotNull($pesan->ip_address);
        $this->assertNull($pesan->dibaca_pada);
    }

    public function test_validasi_pesan_kontak(): void
    {
        $this->post(route('kontak.kirim'), [])
            ->assertSessionHasErrors(['nama', 'email', 'subjek', 'pesan']);

        $this->post(route('kontak.kirim'), $this->dataPesan([
            'email' => 'bukan-email',
            'subjek' => 'subjek-tidak-valid',
        ]))->assertSessionHasErrors(['email', 'subjek']);

        $this->assertDatabaseCount('pesan_kontak', 0);
    }

    public function test_honeypot_menolak_pesan_otomatis(): void
    {
        $this->post(route('kontak.kirim'), $this->dataPesan([
            'website' => 'https://spam.example.com',
        ]))->assertSessionHasErrors('website');

        $this->assertDatabaseCount('pesan_kontak', 0);
    }

    public function test_admin_dapat_melihat_dan_menandai_pesan_kontak_dibaca(): void
    {
        $this->masukSebagai('admin');

        $pesan = $this->buatPesan();

        $page = $this->get(route('admin.cms.pesan-kontak.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/Cms/PesanKontak/index', $page['component']);
        $this->assertCount(1, $page['props']['pesanKontak']['data']);
        $this->assertSame('Informasi Program Tes', $page['props']['pesanKontak']['data'][0]['subjek_label']);

        $this->patch(route('admin.cms.pesan-kontak.baca', $pesan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($pesan->fresh()->dibaca_pada);
    }

    public function test_admin_dapat_mencari_dan_memfilter_pesan_kontak(): void
    {
        $this->masukSebagai('admin');

        $pesanBaru = $this->buatPesan([
            'nama' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'pesan' => 'Pertanyaan tentang jadwal tes.',
        ]);
        $pesanDibaca = $this->buatPesan([
            'nama' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'pesan' => 'Permintaan informasi biaya.',
            'dibaca_pada' => now(),
        ]);

        $halamanBaru = $this->get('/admin/cms/pesan-kontak?f_status=baru')
            ->assertOk()
            ->inertiaPage();
        $this->assertSame(1, $halamanBaru['props']['pesanKontak']['total']);
        $this->assertSame($pesanBaru->id, $halamanBaru['props']['pesanKontak']['data'][0]['id']);

        $halamanCari = $this->get('/admin/cms/pesan-kontak?q=biaya')
            ->assertOk()
            ->inertiaPage();
        $this->assertSame(1, $halamanCari['props']['pesanKontak']['total']);
        $this->assertSame($pesanDibaca->id, $halamanCari['props']['pesanKontak']['data'][0]['id']);

        $halamanDibaca = $this->get('/admin/cms/pesan-kontak?f_status=dibaca')
            ->assertOk()
            ->inertiaPage();
        $this->assertSame(1, $halamanDibaca['props']['pesanKontak']['total']);
        $this->assertSame($pesanDibaca->id, $halamanDibaca['props']['pesanKontak']['data'][0]['id']);
    }

    public function test_role_tanpa_permission_baca_tidak_dapat_menandai_pesan(): void
    {
        $role = Role::create(['name' => 'pesan-kontak-baca', 'guard_name' => 'web']);
        $role->syncPermissions(['admin.cms.pesan-kontak.daftar']);
        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole($role);
        $pesan = $this->buatPesan();

        $this->actingAs($pengguna)
            ->get('/admin/cms/pesan-kontak')
            ->assertOk();

        $this->actingAs($pengguna)
            ->patch(route('admin.cms.pesan-kontak.baca', $pesan))
            ->assertForbidden();

        $this->assertNull($pesan->fresh()->dibaca_pada);
    }

    public function test_rate_limit_membatasi_pengiriman_pesan(): void
    {
        foreach (range(1, 5) as $ignored) {
            $this->post(route('kontak.kirim'), $this->dataPesan())
                ->assertRedirect();
        }

        $this->post(route('kontak.kirim'), $this->dataPesan())
            ->assertStatus(429);
    }
}
