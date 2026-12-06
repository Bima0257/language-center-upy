<?php

namespace Tests\Feature\DataInduk;

use App\Enums\StatusSertifikat;
use App\Enums\StatusSesi;
use App\Models\Pengguna;
use App\Models\ProgramTes;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Models\Ujian;
use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SertifikatTest extends TestCase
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

    private function buatSertifikat(
        Pengguna $peserta,
        ?string $nomor = null,
        ?Carbon $berlakuHingga = null,
        ?Ujian $ujian = null,
    ): Sertifikat {
        $ujian ??= Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        $sesi = SesiUjian::create([
            'ujian_id' => $ujian->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => now(),
            'skor_total' => 80,
            'skor_total_maksimum' => 100,
        ]);

        return Sertifikat::create([
            'sesi_ujian_id' => $sesi->id,
            'nomor_sertifikat' => $nomor ?? '001/UJI/'.now()->format('Y'),
            'diterbitkan_pada' => now(),
            'berlaku_hingga' => $berlakuHingga ?? now()->addYear(),
        ]);
    }

    private function buatSesi(
        Pengguna $peserta,
        ?Ujian $ujian = null,
        StatusSesi $status = StatusSesi::SUBMITTED,
        bool $lulus = true,
    ): SesiUjian {
        $ujian ??= Ujian::where('judul', 'Ujian Resmi EPT')->firstOrFail();

        return SesiUjian::create([
            'ujian_id' => $ujian->id,
            'pengguna_id' => $peserta->id,
            'status' => $status,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => $status === StatusSesi::SUBMITTED ? now() : null,
            'skor_total' => 80,
            'skor_total_maksimum' => 100,
            'lulus' => $lulus,
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.sertifikat.daftar'))->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');

        $this->get(route('admin.sertifikat.daftar'))->assertForbidden();
    }

    public function test_admin_dapat_melihat_daftar_sertifikat(): void
    {
        $this->masukSebagai('admin');

        $page = $this->get(route('admin.sertifikat.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/DataInduk/Sertifikat/index', $page['component']);
        $this->assertArrayHasKey('sertifikat', $page['props']);
        $this->assertArrayHasKey('data', $page['props']['sertifikat']);
        $this->assertArrayHasKey('total', $page['props']['sertifikat']);
    }

    public function test_pencarian_sertifikat_berdasarkan_nomor(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sertifikat = $this->buatSertifikat($peserta, 'CARI-001/UJI/2026');

        $page = $this->get(route('admin.sertifikat.daftar', ['q' => 'CARI-001']))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $page['props']['sertifikat']['total']);
        $this->assertSame($sertifikat->nomor_sertifikat, $page['props']['sertifikat']['data'][0]['nomor_sertifikat']);
    }

    public function test_filter_status_sertifikat_aktif_dan_kadaluarsa(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $this->buatSertifikat($peserta, 'AKTIF-001/UJI/2026', now()->addYear());
        $this->buatSertifikat($peserta, 'KADALUARSA-001/UJI/2026', now()->subYear());

        $aktif = $this->get(route('admin.sertifikat.daftar', ['f_status' => 'aktif']))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $aktif['props']['sertifikat']['total']);
        $this->assertSame('AKTIF-001/UJI/2026', $aktif['props']['sertifikat']['data'][0]['nomor_sertifikat']);

        $kadaluarsa = $this->get(route('admin.sertifikat.daftar', ['f_status' => 'kadaluarsa']))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $kadaluarsa['props']['sertifikat']['total']);
        $this->assertSame('KADALUARSA-001/UJI/2026', $kadaluarsa['props']['sertifikat']['data'][0]['nomor_sertifikat']);
    }

    public function test_filter_sertifikat_berdasarkan_ujian(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $ujianTryout = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();
        $ujianResmi = Ujian::where('judul', 'Ujian Resmi EPT')->firstOrFail();

        $this->buatSertifikat($peserta, 'TRYOUT-001/UJI/2026', now()->addYear(), $ujianTryout);
        $this->buatSertifikat($peserta, 'RESMI-001/UJI/2026', now()->addYear(), $ujianResmi);

        $page = $this->get(route('admin.sertifikat.daftar', ['f_ujian_id' => $ujianTryout->id]))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $page['props']['sertifikat']['total']);
        $this->assertSame('TRYOUT-001/UJI/2026', $page['props']['sertifikat']['data'][0]['nomor_sertifikat']);
    }

    public function test_filter_sertifikat_berdasarkan_program_tes(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $programTesLain = ProgramTes::create([
            'kode' => '099',
            'nama' => 'Program Tes Laporan Sertifikat',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);
        $ujianLain = Ujian::create([
            'program_tes_id' => $programTesLain->id,
            'judul' => 'Ujian Program Laporan Sertifikat',
            'mode' => 'tryout',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        $this->buatSertifikat($peserta, 'PROGRAM-001/UJI/2026', now()->addYear(), $ujianLain);

        $page = $this->get(route('admin.sertifikat.daftar', ['f_program_tes_id' => $programTesLain->id]))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $page['props']['sertifikat']['total']);
        $this->assertSame('PROGRAM-001/UJI/2026', $page['props']['sertifikat']['data'][0]['nomor_sertifikat']);
    }

    public function test_statistik_sertifikat_peserta_tidak_menghitung_sertifikat_kedaluwarsa(): void
    {
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $repo = app(SertifikatRepositoryInterface::class);

        $this->buatSertifikat($peserta, 'STATISTIK-KEDALUWARSA/UJI/2026', now()->subDay());
        $this->assertSame(0, $repo->hitungUntukPengguna($peserta->id));

        $this->buatSertifikat($peserta, 'STATISTIK-AKTIF/UJI/2026', now()->addYear());
        $this->assertSame(1, $repo->hitungUntukPengguna($peserta->id));
    }

    public function test_daftar_sertifikat_menggunakan_pagination_server_side(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();

        for ($nomor = 1; $nomor <= 12; $nomor++) {
            $this->buatSertifikat(
                $peserta,
                sprintf('PAGE-%02d/UJI/2026', $nomor),
                now()->addYear(),
            );
        }

        $page = $this->get(route('admin.sertifikat.daftar', ['per_page' => 10]))
            ->assertOk()
            ->inertiaPage();

        $this->assertCount(10, $page['props']['sertifikat']['data']);
        $this->assertSame(12, $page['props']['sertifikat']['total']);
        $this->assertSame(10, $page['props']['sertifikat']['per_page']);
    }

    public function test_admin_dapat_membuka_halaman_cetak_sertifikat(): void
    {
        $this->masukSebagai('admin');

        $sertifikat = $this->buatSertifikat(
            Pengguna::where('email', 'peserta@toefl.test')->firstOrFail(),
        );

        $page = $this->get(route('admin.sertifikat.cetak', $sertifikat->id))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Ujian/Sertifikat/Detail', $page['component']);
        $this->assertSame($sertifikat->nomor_sertifikat, $page['props']['sertifikat']['certificateNo']);
        $this->assertSame(route('admin.sertifikat.daftar'), $page['props']['backUrl']);
    }

    public function test_peserta_tidak_dapat_membuka_halaman_cetak_sertifikat(): void
    {
        $this->masukSebagai('peserta');

        $sertifikat = $this->buatSertifikat(
            Pengguna::where('email', 'peserta@toefl.test')->firstOrFail(),
        );

        $this->get(route('admin.sertifikat.cetak', $sertifikat->id))
            ->assertForbidden();
    }

    public function test_admin_dapat_menerbitkan_sertifikat_manual_untuk_sesi_lulus(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertRedirect()->assertSessionHas('success');

        $sertifikat = Sertifikat::where('sesi_ujian_id', $sesi->id)->firstOrFail();

        $this->assertNotSame('', $sertifikat->nomor_sertifikat);
        $this->assertSame(64, strlen($sertifikat->verifikasi_token));
        $this->assertTrue($sertifikat->berlaku_hingga->greaterThan($sertifikat->diterbitkan_pada));
    }

    public function test_penerbitan_manual_menolak_sesi_yang_tidak_lulus(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta, lulus: false);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_penerbitan_manual_menolak_sesi_tryout(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $ujianTryout = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();
        $sesi = $this->buatSesi($peserta, $ujianTryout);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_penerbitan_manual_menolak_sesi_yang_belum_diserahkan(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta, status: StatusSesi::IN_PROGRESS);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_penerbitan_manual_menolak_sesi_yang_sudah_punya_sertifikat(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);

        $this->post('/admin/sertifikat', ['sesi_ujian_id' => $sesi->id])->assertRedirect();

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertSame(1, Sertifikat::where('sesi_ujian_id', $sesi->id)->count());
    }

    public function test_penerbitan_manual_menolak_sesi_yang_masih_ditandai(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);
        $sesi->update(['ditandai' => true]);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_penerbitan_manual_menolak_sesi_yang_hasilnya_dibatalkan(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);
        $sesi->update(['status_tinjauan' => 'dibatalkan']);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_sesi_layak_sertifikat_tidak_memuat_sesi_ditandai_atau_dibatalkan(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sesiNormal = $this->buatSesi($peserta);
        $sesiDitandai = $this->buatSesi($peserta);
        $sesiDitandai->update(['ditandai' => true]);
        $sesiDibatalkan = $this->buatSesi($peserta);
        $sesiDibatalkan->update(['status_tinjauan' => 'dibatalkan']);

        $page = $this->get(route('admin.sertifikat.daftar'))
            ->assertOk()
            ->inertiaPage();

        $sesiLulus = collect($page['props']['sesiLulus'])->pluck('value');

        $this->assertTrue($sesiLulus->contains($sesiNormal->id));
        $this->assertFalse($sesiLulus->contains($sesiDitandai->id));
        $this->assertFalse($sesiLulus->contains($sesiDibatalkan->id));
    }

    public function test_peserta_dapat_melihat_daftar_sertifikat_miliknya_saja(): void
    {
        $peserta = $this->masukSebagai('peserta');
        $pesertaLain = Pengguna::where('email', 'demo-peserta@toefl.test')->firstOrFail();
        $sertifikatSendiri = $this->buatSertifikat($peserta, 'DAFTAR-001/UJI/2026', now()->addYear());
        $this->buatSertifikat($pesertaLain, 'DAFTAR-002/UJI/2026', now()->addYear());

        $page = $this->get('/ujian/sertifikat')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Ujian/Sertifikat/index', $page['component']);
        $nomorSertifikat = collect($page['props']['sertifikat']['data'])
            ->pluck('nomor_sertifikat');

        $this->assertTrue($nomorSertifikat->contains($sertifikatSendiri->nomor_sertifikat));
        $this->assertFalse($nomorSertifikat->contains('DAFTAR-002/UJI/2026'));
    }

    public function test_sertifikat_kedaluwarsa_tidak_ditandai_aktif(): void
    {
        $this->masukSebagai('peserta');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sertifikat = $this->buatSertifikat($peserta, 'KEDALUWARSA-PESERTA/UJI/2026', now()->subDay());

        $page = $this->get(route('ujian.sertifikat.detail', $sertifikat->id))
            ->assertOk()
            ->inertiaPage();

        $this->assertFalse($page['props']['sertifikat']['aktif']);
        $this->assertTrue($page['props']['sertifikat']['kedaluwarsa']);
        $this->assertSame('kedaluwarsa', $page['props']['sertifikat']['statusTampilan']);
    }

    public function test_sertifikat_dicabut_tidak_ditandai_aktif(): void
    {
        $this->masukSebagai('peserta');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sertifikat = $this->buatSertifikat($peserta, 'DICABUT-PESERTA/UJI/2026', now()->addYear());
        $sertifikat->update([
            'status' => StatusSertifikat::DICABUT->value,
            'alasan_pencabutan' => 'Hasil ujian dibatalkan.',
        ]);

        $page = $this->get(route('ujian.sertifikat.detail', $sertifikat->id))
            ->assertOk()
            ->inertiaPage();

        $this->assertFalse($page['props']['sertifikat']['aktif']);
        $this->assertFalse($page['props']['sertifikat']['kedaluwarsa']);
        $this->assertSame('dicabut', $page['props']['sertifikat']['statusTampilan']);
    }

    public function test_penerbitan_manual_menolak_sesi_flagged_yang_belum_sah(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);
        $sesi->update(['ditandai' => true]);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_penerbitan_manual_menolak_sesi_ujian_ulang(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);
        $sesi->update(['status_tinjauan' => 'ujian_ulang', 'ditandai' => true]);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_penerbitan_manual_menolak_sesi_dibatalkan(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);
        $sesi->update(['status_tinjauan' => 'dibatalkan', 'ditandai' => true]);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_penerbitan_manual_mengizinkan_sesi_yang_sudah_sah_dan_menghapus_error(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);
        $sesi->update([
            'status_tinjauan' => 'sah',
            'ditandai' => true,
            'sertifikat_gagal_pada' => now(),
            'sertifikat_error' => 'Format nomor tidak valid.',
        ]);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('sertifikat', [
            'sesi_ujian_id' => $sesi->id,
            'status' => StatusSertifikat::AKTIF->value,
        ]);
        $this->assertNull($sesi->fresh()->sertifikat_error);
        $this->assertNull($sesi->fresh()->sertifikat_gagal_pada);
    }

    public function test_superadmin_dapat_mencabut_sertifikat_dengan_alasan(): void
    {
        $admin = $this->masukSebagai('superadmin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sertifikat = $this->buatSertifikat($peserta);

        $this->post(route('admin.sertifikat.cabut', $sertifikat->id), [
            'alasan' => 'Data hasil ujian tidak sah.',
        ])->assertRedirect()->assertSessionHas('success');

        $sertifikat->refresh();
        $this->assertSame(StatusSertifikat::DICABUT, $sertifikat->status);
        $this->assertSame('Data hasil ujian tidak sah.', $sertifikat->alasan_pencabutan);
        $this->assertNotNull($sertifikat->dicabut_pada);
        $this->assertSame($admin->id, $sertifikat->dicabut_oleh_id);

        $verifikasi = $this->get(route('sertifikat.verifikasi', $sertifikat->verifikasi_token))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('dicabut', $verifikasi['props']['sertifikat']['status']);
        $this->assertFalse($verifikasi['props']['sertifikat']['aktif']);
    }

    public function test_nomor_identitas_publik_dan_cetak_memakai_format_berbeda(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $nomorAsli = $peserta->profilPeserta->nomor_identitas;
        $sesi = $this->buatSesi($peserta);

        $this->post('/admin/sertifikat', ['sesi_ujian_id' => $sesi->id])->assertRedirect();

        $sertifikat = Sertifikat::where('sesi_ujian_id', $sesi->id)->firstOrFail();

        $publik = $this->get(route('sertifikat.verifikasi', $sertifikat->verifikasi_token))
            ->assertOk()
            ->inertiaPage();

        $this->assertNotSame($nomorAsli, $publik['props']['sertifikat']['nomor_identitas']);
        $this->assertStringContainsString('*', $publik['props']['sertifikat']['nomor_identitas']);

        $cetak = $this->get(route('admin.sertifikat.cetak', $sertifikat->id))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame($nomorAsli, $cetak['props']['sertifikat']['studentId']);
    }

    public function test_sertifikat_memakai_snapshot_identitas_sesi(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);

        $sesi->update([
            'snapshot_identitas' => [
                'nama' => 'Nama Saat Ujian',
                'nomor_identitas' => 'SNAP-12345',
            ],
        ]);

        $this->post('/admin/sertifikat', ['sesi_ujian_id' => $sesi->id])->assertRedirect();

        $sertifikat = Sertifikat::where('sesi_ujian_id', $sesi->id)->firstOrFail();

        $cetak = $this->get(route('admin.sertifikat.cetak', $sertifikat->id))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Nama Saat Ujian', $cetak['props']['sertifikat']['testTakerName']);
        $this->assertSame('SNAP-12345', $cetak['props']['sertifikat']['studentId']);

        $peserta->profilPeserta->update(['nomor_identitas' => 'CHANGED-999']);

        $cetakUlang = $this->get(route('admin.sertifikat.cetak', $sertifikat->id))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('SNAP-12345', $cetakUlang['props']['sertifikat']['studentId']);
    }
}
