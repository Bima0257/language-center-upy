<?php

namespace Tests\Feature\Admin\Cms;

use App\Models\KeunggulanPlatform;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeunggulanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        KeunggulanPlatform::query()->delete();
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

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function dataKeunggulan(array $override = []): array
    {
        return [
            'judul' => 'Tes Digital Terintegrasi',
            'deskripsi' => 'Pendaftaran, pelaksanaan tes, hasil, dan sertifikat dikelola dalam satu platform.',
            'ikon' => 'device-laptop',
            'aktif' => true,
            ...$override,
        ];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/cms/keunggulan')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/cms/keunggulan')->assertForbidden();
    }

    public function test_admin_dapat_melihat_halaman_keunggulan(): void
    {
        $this->masukSebagai('admin');

        KeunggulanPlatform::create([
            ...$this->dataKeunggulan(),
            'urutan' => 1,
        ]);

        $page = $this->get(route('admin.cms.keunggulan.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/Cms/Keunggulan/index', $page['component']);
        $this->assertCount(1, $page['props']['keunggulan']);
        $this->assertSame('Tes Digital Terintegrasi', $page['props']['keunggulan'][0]['judul']);
        $this->assertNotEmpty($page['props']['ikonOptions']);
    }

    public function test_admin_dapat_menambah_keunggulan_dengan_urutan_berikutnya(): void
    {
        $this->masukSebagai('admin');

        KeunggulanPlatform::create([
            ...$this->dataKeunggulan(['judul' => 'Keunggulan Lama']),
            'urutan' => 4,
        ]);

        $this->post(route('admin.cms.keunggulan.simpan'), $this->dataKeunggulan([
            'judul' => 'Keunggulan Baru',
        ]))->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('keunggulan_platform', [
            'judul' => 'Keunggulan Baru',
            'urutan' => 5,
        ]);
    }

    public function test_ikon_harus_berasal_dari_daftar_yang_diizinkan(): void
    {
        $this->masukSebagai('admin');

        $this->post(route('admin.cms.keunggulan.simpan'), $this->dataKeunggulan([
            'ikon' => 'ikon-tidak-valid',
        ]))->assertSessionHasErrors('ikon');

        $this->assertDatabaseCount('keunggulan_platform', 0);
    }

    public function test_admin_dapat_memperbarui_keunggulan(): void
    {
        $this->masukSebagai('admin');

        $keunggulan = KeunggulanPlatform::create([
            ...$this->dataKeunggulan(),
            'urutan' => 1,
        ]);

        $this->put(route('admin.cms.keunggulan.perbarui', $keunggulan), $this->dataKeunggulan([
            'judul' => 'Judul Baru',
            'deskripsi' => 'Deskripsi baru.',
            'ikon' => 'calendar',
            'aktif' => false,
        ]))->assertRedirect()->assertSessionHas('success');

        $keunggulan->refresh();

        $this->assertSame('Judul Baru', $keunggulan->judul);
        $this->assertSame('Deskripsi baru.', $keunggulan->deskripsi);
        $this->assertSame('calendar', $keunggulan->ikon);
        $this->assertFalse($keunggulan->aktif);
    }

    public function test_admin_dapat_menghapus_keunggulan(): void
    {
        $this->masukSebagai('admin');

        $keunggulan = KeunggulanPlatform::create([
            ...$this->dataKeunggulan(),
            'urutan' => 1,
        ]);

        $this->delete(route('admin.cms.keunggulan.hapus', $keunggulan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('keunggulan_platform', ['id' => $keunggulan->id]);
    }

    public function test_admin_dapat_mengubah_urutan_keunggulan(): void
    {
        $this->masukSebagai('admin');

        $items = collect([
            KeunggulanPlatform::create([...$this->dataKeunggulan(['judul' => 'Keunggulan 1']), 'urutan' => 1]),
            KeunggulanPlatform::create([...$this->dataKeunggulan(['judul' => 'Keunggulan 2']), 'urutan' => 2]),
            KeunggulanPlatform::create([...$this->dataKeunggulan(['judul' => 'Keunggulan 3']), 'urutan' => 3]),
        ]);

        $idsTerbalik = $items->pluck('id')->reverse()->values()->all();

        $this->post(route('admin.cms.keunggulan.urutkan'), [
            'keunggulan' => $idsTerbalik,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(
            $idsTerbalik,
            KeunggulanPlatform::query()->orderBy('urutan')->pluck('id')->all(),
        );
    }

    public function test_reorder_menolak_daftar_keunggulan_yang_tidak_lengkap(): void
    {
        $this->masukSebagai('admin');

        $pertama = KeunggulanPlatform::create([
            ...$this->dataKeunggulan(['judul' => 'Keunggulan 1']),
            'urutan' => 1,
        ]);
        KeunggulanPlatform::create([
            ...$this->dataKeunggulan(['judul' => 'Keunggulan 2']),
            'urutan' => 2,
        ]);

        $this->post(route('admin.cms.keunggulan.urutkan'), [
            'keunggulan' => [$pertama->id],
        ])->assertSessionHasErrors('keunggulan');

        $this->assertSame(1, $pertama->fresh()->urutan);
    }
}
