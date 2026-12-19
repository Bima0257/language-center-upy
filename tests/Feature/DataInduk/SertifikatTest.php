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
use App\Services\LayananQrCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Mockery;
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
        $pengguna = Pengguna::where('email', $peran.'@ept.test')->firstOrFail();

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
        $this->assertSame(0, $page['props']['sertifikat']['total']);
        $this->assertNull($page['props']['programTesTerpilih']);
        $this->assertArrayHasKey('ringkasanProgramTes', $page['props']);
        $this->assertNotEmpty($page['props']['ringkasanProgramTes']);
        $this->assertArrayHasKey('jumlahSertifikat', $page['props']['ringkasanProgramTes'][0]);
    }

    public function test_pencarian_sertifikat_berdasarkan_nomor(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();
        $sertifikat = $this->buatSertifikat($peserta, 'CARI-001/UJI/2026');

        $page = $this->get(route('admin.sertifikat.daftar', [
            'program_tes_id' => $ujian->program_tes_id,
            'q' => 'CARI-001',
        ]))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $page['props']['sertifikat']['total']);
        $this->assertSame($sertifikat->nomor_sertifikat, $page['props']['sertifikat']['data'][0]['nomor_sertifikat']);
    }

    public function test_filter_status_sertifikat_aktif_dan_kadaluarsa(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();
        $this->buatSertifikat($peserta, 'AKTIF-001/UJI/2026', now()->addYear());
        $this->buatSertifikat($peserta, 'KADALUARSA-001/UJI/2026', now()->subYear());

        $aktif = $this->get(route('admin.sertifikat.daftar', [
            'program_tes_id' => $ujian->program_tes_id,
            'f_status' => 'aktif',
        ]))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $aktif['props']['sertifikat']['total']);
        $this->assertSame('AKTIF-001/UJI/2026', $aktif['props']['sertifikat']['data'][0]['nomor_sertifikat']);

        $kadaluarsa = $this->get(route('admin.sertifikat.daftar', [
            'program_tes_id' => $ujian->program_tes_id,
            'f_status' => 'kadaluarsa',
        ]))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $kadaluarsa['props']['sertifikat']['total']);
        $this->assertSame('KADALUARSA-001/UJI/2026', $kadaluarsa['props']['sertifikat']['data'][0]['nomor_sertifikat']);
    }

    public function test_filter_sertifikat_berdasarkan_ujian(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $ujianTryout = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();
        $ujianResmi = Ujian::where('judul', 'Ujian Resmi EPT')->firstOrFail();

        $this->buatSertifikat($peserta, 'TRYOUT-001/UJI/2026', now()->addYear(), $ujianTryout);
        $this->buatSertifikat($peserta, 'RESMI-001/UJI/2026', now()->addYear(), $ujianResmi);

        $page = $this->get(route('admin.sertifikat.daftar', [
            'program_tes_id' => $ujianTryout->program_tes_id,
            'f_ujian_id' => $ujianTryout->id,
        ]))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $page['props']['sertifikat']['total']);
        $this->assertSame('TRYOUT-001/UJI/2026', $page['props']['sertifikat']['data'][0]['nomor_sertifikat']);
    }

    public function test_filter_sertifikat_berdasarkan_program_tes(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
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

        $page = $this->get(route('admin.sertifikat.daftar', [
            'program_tes_id' => $programTesLain->id,
        ]))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame($programTesLain->id, $page['props']['programTesTerpilih']['id']);
        $this->assertSame(1, $page['props']['sertifikat']['total']);
        $this->assertSame('PROGRAM-001/UJI/2026', $page['props']['sertifikat']['data'][0]['nomor_sertifikat']);

        $fallback = $this->get(route('admin.sertifikat.daftar', [
            'f_program_tes_id' => $programTesLain->id,
        ]))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame($programTesLain->id, $fallback['props']['programTesTerpilih']['id']);
        $this->assertSame(1, $fallback['props']['sertifikat']['total']);
    }

    public function test_grouping_program_tes_menampilkan_jumlah_sertifikat(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $programTes = ProgramTes::create([
            'kode' => 'GRO',
            'nama' => 'Program Tes Grouping Sertifikat',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Grouping Sertifikat',
            'mode' => 'tryout',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $this->buatSertifikat($peserta, 'GROUPING-001/UJI/2026', now()->addYear(), $ujian);

        $page = $this->get(route('admin.sertifikat.daftar'))
            ->assertOk()
            ->inertiaPage();

        $ringkasan = collect($page['props']['ringkasanProgramTes'])->firstWhere('id', $programTes->id);

        $this->assertNotNull($ringkasan);
        $this->assertSame(1, $ringkasan['jumlahSertifikat']);
    }

    public function test_statistik_sertifikat_peserta_tidak_menghitung_sertifikat_kedaluwarsa(): void
    {
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $repo = app(SertifikatRepositoryInterface::class);

        $this->buatSertifikat($peserta, 'STATISTIK-KEDALUWARSA/UJI/2026', now()->subDay());
        $this->assertSame(0, $repo->hitungUntukPengguna($peserta->id));

        $this->buatSertifikat($peserta, 'STATISTIK-AKTIF/UJI/2026', now()->addYear());
        $this->assertSame(1, $repo->hitungUntukPengguna($peserta->id));
    }

    public function test_daftar_sertifikat_menggunakan_pagination_server_side(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        for ($nomor = 1; $nomor <= 12; $nomor++) {
            $this->buatSertifikat(
                $peserta,
                sprintf('PAGE-%02d/UJI/2026', $nomor),
                now()->addYear(),
            );
        }

        $page = $this->get(route('admin.sertifikat.daftar', [
            'program_tes_id' => $ujian->program_tes_id,
            'per_page' => 10,
        ]))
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
            Pengguna::where('email', 'peserta@ept.test')->firstOrFail(),
        );

        $page = $this->get(route('admin.sertifikat.cetak', $sertifikat->id))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Ujian/Sertifikat/Detail', $page['component']);
        $this->assertSame($sertifikat->nomor_sertifikat, $page['props']['sertifikat']['certificateNo']);
        $this->assertSame(route('admin.sertifikat.daftar'), $page['props']['backUrl']);
    }

    public function test_data_tampilan_sertifikat_memuat_identitas_akademik_dan_mode_ujian(): void
    {
        $this->masukSebagai('admin');

        $sertifikat = $this->buatSertifikat(
            Pengguna::where('email', 'peserta@ept.test')->firstOrFail(),
        );

        $page = $this->get(route('admin.sertifikat.cetak', $sertifikat->id))
            ->assertOk()
            ->inertiaPage();

        $data = $page['props']['sertifikat'];

        $this->assertSame('Online', $data['testMode']);
        $this->assertSame('0502018501', $data['headNidn']);
        $this->assertSame('Language Center Universitas PGRI Yogyakarta', $data['institutionName']);
        $this->assertSame(
            'Jl. PGRI I No. 117, Sonosewu, Bantul, D.I. Yogyakarta 55182',
            $data['institutionAddress'],
        );
        $this->assertArrayHasKey('studyProgram', $data);
        $this->assertArrayHasKey('faculty', $data);
        $this->assertArrayHasKey('administrationDate', $data);
        $this->assertNotSame('-', $data['administrationDate']);
        $this->assertArrayNotHasKey('headNis', $data);
    }

    public function test_data_tampilan_sertifikat_offline_memakai_mode_paper(): void
    {
        $this->masukSebagai('admin');

        $ujianOffline = Ujian::create([
            'program_tes_id' => ProgramTes::where('nama', 'EPT')->firstOrFail()->id,
            'judul' => 'Ujian Offline Sertifikat',
            'mode' => 'official',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
            'durasi_menit' => 90,
            'aktif' => true,
        ]);

        $sertifikat = $this->buatSertifikat(
            Pengguna::where('email', 'peserta@ept.test')->firstOrFail(),
            ujian: $ujianOffline,
        );

        $page = $this->get(route('admin.sertifikat.cetak', $sertifikat->id))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Paper', $page['props']['sertifikat']['testMode']);
    }

    public function test_peserta_tidak_dapat_membuka_halaman_cetak_sertifikat(): void
    {
        $this->masukSebagai('peserta');

        $sertifikat = $this->buatSertifikat(
            Pengguna::where('email', 'peserta@ept.test')->firstOrFail(),
        );

        $this->get(route('admin.sertifikat.cetak', $sertifikat->id))
            ->assertForbidden();
    }

    public function test_admin_dapat_menerbitkan_sertifikat_manual_untuk_sesi_lulus(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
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
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta, lulus: false);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_penerbitan_manual_menolak_sesi_tryout(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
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
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta, status: StatusSesi::IN_PROGRESS);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_penerbitan_manual_menolak_sesi_yang_sudah_punya_sertifikat(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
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
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);
        $sesi->update(['ditandai' => true]);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_penerbitan_manual_menolak_sesi_yang_hasilnya_tidak_sah(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);
        $sesi->update(['status_tinjauan' => 'tidak_sah']);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_peserta_dapat_melihat_daftar_sertifikat_miliknya_saja(): void
    {
        $peserta = $this->masukSebagai('peserta');
        $pesertaLain = Pengguna::where('email', 'demo-peserta@ept.test')->firstOrFail();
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
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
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
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sertifikat = $this->buatSertifikat($peserta, 'DICABUT-PESERTA/UJI/2026', now()->addYear());
        $sertifikat->update([
            'status' => StatusSertifikat::DICABUT->value,
            'alasan_pencabutan' => 'Hasil ujian tidak sah.',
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
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);
        $sesi->update(['ditandai' => true]);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_penerbitan_manual_menolak_sesi_tidak_sah(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);
        $sesi->update(['status_tinjauan' => 'tidak_sah', 'ditandai' => true]);

        $this->post('/admin/sertifikat', [
            'sesi_ujian_id' => $sesi->id,
        ])->assertSessionHasErrors('sesi_ujian_id');

        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_penerbitan_manual_mengizinkan_sesi_yang_sudah_sah_dan_menghapus_error(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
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
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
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

    public function test_halaman_scan_sertifikat_dapat_diakses_publik(): void
    {
        $page = $this->get(route('sertifikat.scan'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Sertifikat/Scan/index', $page['component']);
    }

    public function test_verifikasi_sertifikat_publik_tetap_dapat_diakses_dengan_sesi_login_kedaluwarsa(): void
    {
        $pengguna = $this->masukSebagai('peserta');
        $sertifikat = $this->buatSertifikat($pengguna);

        $pengguna->forceFill(['password' => bcrypt('password-baru')])->save();
        $pengguna->increment('session_version');
        $this->actingAs($pengguna->fresh());

        $this->get(route('sertifikat.scan'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Sertifikat/Scan/index'));

        $this->get(route('sertifikat.verifikasi', $sertifikat->verifikasi_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Sertifikat/Verifikasi/index'));

        $this->get('/profil')->assertRedirect(route('login'));
    }

    public function test_verifikasi_sertifikat_publik_tetap_dapat_diakses_saat_akun_login_dinonaktifkan(): void
    {
        $pengguna = $this->masukSebagai('peserta');
        $sertifikat = $this->buatSertifikat($pengguna);

        $pengguna->update(['aktif' => false, 'status' => false]);
        $this->actingAs($pengguna->fresh());

        $this->get(route('sertifikat.scan'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Sertifikat/Scan/index'));

        $this->get(route('sertifikat.verifikasi', $sertifikat->verifikasi_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Sertifikat/Verifikasi/index'));

        $this->get('/profil')->assertRedirect(route('login'));
    }

    public function test_tamu_diarahkan_ke_login_untuk_cek_sertifikat(): void
    {
        $this->get(route('admin.sertifikat.scan'))->assertRedirect('/login');
    }

    public function test_peserta_tidak_dapat_mengakses_cek_sertifikat(): void
    {
        $this->masukSebagai('peserta');

        $this->get(route('admin.sertifikat.scan'))->assertForbidden();
    }

    public function test_admin_dapat_membuka_halaman_cek_sertifikat(): void
    {
        $this->masukSebagai('admin');

        $page = $this->get(route('admin.sertifikat.scan'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/DataInduk/Sertifikat/Scan', $page['component']);
        $this->assertNull($page['props']['sertifikat']);
        $this->assertNull($page['props']['preview']);
        $this->assertNull($page['props']['sertifikatId']);
        $this->assertSame('', $page['props']['nomor']);
    }

    public function test_admin_dapat_memeriksa_sertifikat_manual_dengan_nomor(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sertifikat = $this->buatSertifikat($peserta, '001/UJI/2026');

        $page = $this->get(route('admin.sertifikat.scan', ['nomor' => '001/UJI/2026']))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/DataInduk/Sertifikat/Scan', $page['component']);
        $this->assertSame('001/UJI/2026', $page['props']['nomor']);
        $this->assertSame(
            $sertifikat->nomor_sertifikat,
            $page['props']['sertifikat']['nomor_sertifikat'],
        );
        $this->assertTrue($page['props']['sertifikat']['aktif']);
        $this->assertSame($sertifikat->id, $page['props']['sertifikatId']);
        $this->assertSame(
            $sertifikat->nomor_sertifikat,
            $page['props']['preview']['certificateNo'],
        );
    }

    public function test_admin_mendapat_pesan_jika_nomor_sertifikat_tidak_ditemukan(): void
    {
        $this->masukSebagai('admin');

        $page = $this->get(route('admin.sertifikat.scan', ['nomor' => 'TIDAK-ADA']))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('TIDAK-ADA', $page['props']['nomor']);
        $this->assertNull($page['props']['sertifikat']);
        $this->assertNull($page['props']['preview']);
        $this->assertNull($page['props']['sertifikatId']);
    }

    public function test_admin_dapat_memeriksa_sertifikat_dengan_token_scan(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sertifikat = $this->buatSertifikat($peserta);

        $page = $this->get(route('admin.sertifikat.scan', [
            'token' => $sertifikat->verifikasi_token,
        ]))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(
            $sertifikat->verifikasi_token,
            $page['props']['tokenVerifikasi'],
        );
        $this->assertSame(
            $sertifikat->nomor_sertifikat,
            $page['props']['sertifikat']['nomor_sertifikat'],
        );
        $this->assertSame($sertifikat->id, $page['props']['sertifikatId']);
        $this->assertSame(
            $sertifikat->nomor_sertifikat,
            $page['props']['preview']['certificateNo'],
        );
    }

    public function test_qr_sertifikat_mengarah_ke_halaman_verifikasi(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sertifikat = $this->buatSertifikat($peserta);

        $qrCode = Mockery::mock(LayananQrCode::class);
        $qrCode->shouldReceive('dataUri')
            ->once()
            ->withArgs(fn (string $url): bool => str_ends_with(
                $url,
                '/verifikasi-sertifikat/'.$sertifikat->verifikasi_token,
            ))
            ->andReturn('data:image/svg+xml;base64,dGVzdA==');

        $this->app->instance(LayananQrCode::class, $qrCode);

        $this->get(route('admin.sertifikat.cetak', $sertifikat->id))->assertOk();
    }

    public function test_nomor_identitas_publik_dan_cetak_memakai_format_berbeda(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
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

    public function test_admin_default_tidak_dapat_mencabut_sertifikat(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sertifikat = $this->buatSertifikat($peserta);

        $this->post(route('admin.sertifikat.cabut', $sertifikat->id), [
            'alasan' => 'Tidak boleh.',
        ])->assertForbidden();

        $this->assertSame(StatusSertifikat::AKTIF, $sertifikat->fresh()->status);
    }

    public function test_cabut_sertifikat_menolak_alasan_kosong_dan_menyaring_html(): void
    {
        $this->masukSebagai('superadmin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sertifikat = $this->buatSertifikat($peserta);

        $this->post(route('admin.sertifikat.cabut', $sertifikat->id), [
            'alasan' => '<p><br></p>',
        ])->assertSessionHasErrors('alasan');

        $this->assertSame(StatusSertifikat::AKTIF, $sertifikat->fresh()->status);

        $this->post(route('admin.sertifikat.cabut', $sertifikat->id), [
            'alasan' => '<b>Data</b> hasil tidak sah.',
        ])->assertRedirect()->assertSessionHas('success');

        $sertifikat->refresh();
        $this->assertSame(StatusSertifikat::DICABUT, $sertifikat->status);
        $this->assertSame('Data hasil tidak sah.', $sertifikat->alasan_pencabutan);
    }

    public function test_daftar_sertifikat_tidak_mengirim_snapshot_sesi_dan_field_pengguna_berlebih(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sertifikat = $this->buatSertifikat($peserta);

        $sertifikat->sesiUjian->update([
            'snapshot_identitas' => ['nama' => 'Snapshot'],
            'snapshot_penilaian' => ['aturan' => []],
        ]);
        $peserta->update([
            'google_id' => 'google-rahasia',
            'nomor_telepon' => '08123456789',
        ]);

        $programTesId = $sertifikat->sesiUjian->fresh()->ujian->program_tes_id;

        $page = $this->get(route('admin.sertifikat.daftar', [
            'program_tes_id' => $programTesId,
        ]))
            ->assertOk()
            ->inertiaPage();
        $row = $page['props']['sertifikat']['data'][0];

        $this->assertArrayNotHasKey('snapshot_identitas', $row['sesi_ujian']);
        $this->assertArrayNotHasKey('snapshot_penilaian', $row['sesi_ujian']);
        $this->assertArrayNotHasKey('google_id', $row['sesi_ujian']['pengguna']);
        $this->assertArrayNotHasKey('nomor_telepon', $row['sesi_ujian']['pengguna']);
        $this->assertArrayNotHasKey('verifikasi_token', $row);
    }

    public function test_admin_melihat_kandidat_penerbitan_manual_di_halaman_sertifikat(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sesi = $this->buatSesi($peserta);

        $page = $this->get(route('admin.sertifikat.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertTrue(collect($page['props']['sesiLulus'])->contains(
            fn (array $kandidat): bool => $kandidat['value'] === $sesi->id,
        ));
    }

    public function test_scan_admin_menolak_nomor_terlalu_panjang(): void
    {
        $this->masukSebagai('admin');

        $this->get(route('admin.sertifikat.scan', [
            'nomor' => str_repeat('A', 101),
        ]))->assertSessionHasErrors('nomor');
    }

    public function test_sertifikat_memakai_snapshot_identitas_sesi(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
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
