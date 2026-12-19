<?php

namespace Tests\Feature\Ujian;

use App\Enums\StatusPendaftaranUjian;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AsetUjianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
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

    public function test_media_publik_memakai_cache_dan_mendukung_range(): void
    {
        $this->masukSebagai('peserta');
        Storage::disk('public')->put('passages/audio/uji.mp3', str_repeat('A', 1024));

        $response = $this->get('/media/passages/audio/uji.mp3');
        $response->assertOk();

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('max-age=3600', $cacheControl);
        $this->assertStringNotContainsString('no-store', $cacheControl);
        $this->assertNotEmpty($response->headers->get('ETag'));
        $this->assertNotEmpty($response->headers->get('Last-Modified'));
        $this->assertSame('bytes', $response->headers->get('Accept-Ranges'));

        $range = $this->get('/media/passages/audio/uji.mp3', [
            'Range' => 'bytes=0-99',
        ]);
        $range->assertStatus(206);
        $this->assertSame('bytes 0-99/1024', $range->headers->get('Content-Range'));
        $this->assertSame('100', $range->headers->get('Content-Length'));

        $conditional = $this->get('/media/passages/audio/uji.mp3', [
            'If-None-Match' => $response->headers->get('ETag'),
        ]);
        $conditional->assertStatus(304);
    }

    public function test_media_privat_tidak_memakai_cache_media_publik(): void
    {
        $peserta = $this->masukSebagai('peserta');
        Storage::disk('local')->put('ktm/uji-privat.png', str_repeat('B', 128));
        $peserta->profilPeserta->update(['lokasi_ktm' => 'ktm/uji-privat.png']);

        $response = $this->get('/media-privat/ktm/uji-privat.png');
        $response->assertOk();
        $this->assertStringNotContainsString(
            'max-age=3600',
            (string) $response->headers->get('Cache-Control'),
        );
    }

    public function test_pemeriksaan_awal_ujian_resmi_mengirim_daftar_aset_unik(): void
    {
        $peserta = $this->masukSebagai('peserta');
        $ujian = Ujian::where('judul', 'Ujian Resmi EPT')->firstOrFail();
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Aset Uji',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'aktif' => true,
        ]);
        $slot = SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
            'lokasi_bukti_pembayaran' => 'payments/aset.png',
        ]);

        $page = $this->get('/ujian/slot/'.$slot->id.'/pemeriksaan-awal')
            ->assertOk()
            ->inertiaPage();

        $aset = $page['props']['asetUjian'];

        $this->assertNotEmpty($aset);
        $this->assertSame(array_values(array_unique($aset)), $aset);
        $this->assertTrue(collect($aset)->every(
            fn (string $url): bool => str_starts_with($url, '/media/'),
        ));
    }

    public function test_halaman_tryout_tersedia_mengirim_aset_per_tryout(): void
    {
        $this->masukSebagai('peserta');

        $page = $this->get('/ujian/tersedia')
            ->assertOk()
            ->inertiaPage();

        $tryout = collect($page['props']['ujian'])
            ->firstWhere('judul', 'Ujian Tryout EPT');

        $this->assertNotNull($tryout);
        $this->assertContains('/media/assets/audio/demo.mp3', $tryout['aset']);
        $this->assertSame(array_values(array_unique($tryout['aset'])), $tryout['aset']);
    }

    public function test_endpoint_aset_tryout_mengirim_url_media_unik(): void
    {
        $this->masukSebagai('peserta');
        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        $response = $this->getJson('/ujian/tryout/'.$ujian->id.'/aset');
        $response->assertOk();

        $aset = $response->json('aset');

        $this->assertNotEmpty($aset);
        $this->assertSame(array_values(array_unique($aset)), $aset);
        $this->assertContains('/media/assets/audio/demo.mp3', $aset);
        $this->assertTrue(collect($aset)->every(
            fn (string $url): bool => str_starts_with($url, '/media/'),
        ));
    }

    public function test_role_peserta_memiliki_permission_aset_tryout(): void
    {
        $permission = Permission::where('route_name', 'ujian.tryout.aset')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $peserta = Role::where('name', 'peserta')
            ->where('guard_name', 'web')
            ->firstOrFail();

        $this->assertTrue($peserta->hasPermissionTo($permission));
    }

    public function test_endpoint_aset_tryout_menolak_ujian_resmi(): void
    {
        $this->masukSebagai('peserta');
        $ujian = Ujian::where('judul', 'Ujian Resmi EPT')->firstOrFail();

        $this->getJson('/ujian/tryout/'.$ujian->id.'/aset')
            ->assertStatus(422)
            ->assertJsonMissingPath('aset');
    }

    public function test_demo_mengirim_daftar_aset_unik_sesuai_url_halaman_demo(): void
    {
        $this->masukSebagai('admin');
        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        $page = $this->get(route('admin.demo-ujian.mulai', $ujian))
            ->assertOk()
            ->inertiaPage();

        $aset = $page['props']['asetDemo'];

        $this->assertNotEmpty($aset);
        $this->assertSame(array_values(array_unique($aset)), $aset);
        $this->assertContains('/assets/audio/demo.mp3', $aset);
        $this->assertTrue(collect($aset)->every(
            fn (string $url): bool => str_starts_with($url, '/assets/')
                || str_starts_with($url, '/media/'),
        ));
    }
}
