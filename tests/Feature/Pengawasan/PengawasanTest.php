<?php

namespace Tests\Feature\Pengawasan;

use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSertifikat;
use App\Enums\StatusSesi;
use App\Models\Jawaban;
use App\Models\PendaftaranUjian;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\Role;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Soal;
use App\Models\Ujian;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengawasanTest extends TestCase
{
    use RefreshDatabase;

    private static int $programTesCounter = 0;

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

    /**
     * @return array{ujian: Ujian, slot: SlotUjian}
     */
    private function buatUjianResmi(int $batasPelanggaran = 3): array
    {
        self::$programTesCounter++;

        $programTes = ProgramTes::create([
            'kode' => sprintf('%03d', 100 + self::$programTesCounter),
            'nama' => 'Pgns'.self::$programTesCounter,
            'batas_pelanggaran' => $batasPelanggaran,
            'aktif' => true,
        ]);

        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Pengawasan '.uniqid(),
            'mode' => 'official',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Pengawasan '.uniqid(),
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'aktif' => true,
        ]);

        $slot = SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '12:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        return compact('ujian', 'slot');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function buatSesi(Ujian $ujian, SlotUjian $slot, Pengguna $pengguna, array $data = []): SesiUjian
    {
        return SesiUjian::create(array_merge([
            'slot_ujian_id' => $slot->id,
            'ujian_id' => $ujian->id,
            'pengguna_id' => $pengguna->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => now(),
            'jumlah_pelanggaran' => 0,
            'ditandai' => false,
            'lulus' => true,
            'skor_membaca' => 80,
            'skor_menyimak' => 80,
            'skor_total' => 80,
            'skor_total_maksimum' => 100,
        ], $data));
    }

    public function test_peserta_tidak_dapat_mengakses_pengawasan(): void
    {
        $this->masukSebagai('peserta');

        $this->get(route('pengawas.dasbor'))->assertForbidden();
        $this->get(route('pengawas.ditandai'))->assertForbidden();
    }

    public function test_dashboard_hanya_menampilkan_sesi_ujian_resmi(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi();
        $sesiResmi = $this->buatSesi($ujianResmi, $slotResmi, $peserta, [
            'status' => StatusSesi::IN_PROGRESS,
            'diserahkan_pada' => null,
        ]);

        $ujianTryout = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();
        $sesiTryout = SesiUjian::create([
            'ujian_id' => $ujianTryout->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::IN_PROGRESS,
            'dimulai_pada' => now()->subMinutes(5),
            'jumlah_pelanggaran' => 0,
            'ditandai' => false,
        ]);

        $page = $this->get(route('pengawas.dasbor'))->assertOk()->inertiaPage();
        $idSesiAktif = collect($page['props']['sesiAktif'])->pluck('id');

        $this->assertTrue($idSesiAktif->contains($sesiResmi->id));
        $this->assertFalse($idSesiAktif->contains($sesiTryout->id));
        $this->assertSame(
            3,
            collect($page['props']['sesiAktif'])->firstWhere('id', $sesiResmi->id)['batas_pelanggaran'],
        );
    }

    public function test_halaman_ditandai_hanya_menampilkan_tab_tinjauan(): void
    {
        $this->masukSebagai('admin');

        $page = $this->get(route('pengawas.ditandai'))->assertOk()->inertiaPage();

        $this->assertTrue($page['props']['halamanDitandai']);
        $this->assertTrue($page['props']['canViewFlagged']);
        $this->assertTrue($page['props']['canViewDetail']);
        $this->assertCount(0, $page['props']['sesiAktif']);
    }

    public function test_dashboard_tidak_mengirim_data_tinjauan_tanpa_permission(): void
    {
        $pengguna = Pengguna::factory()->create();
        $role = Role::create(['name' => 'pengawas-terbatas', 'guard_name' => 'web']);
        $role->syncPermissions(['pengawas.dasbor']);
        $pengguna->assignRole($role);

        $page = $this->actingAs($pengguna)
            ->get(route('pengawas.dasbor'))
            ->assertOk()
            ->inertiaPage();

        $this->assertFalse($page['props']['canViewFlagged']);
        $this->assertFalse($page['props']['canViewDetail']);
        $this->assertCount(0, $page['props']['sesiDitandai']);
    }

    public function test_batas_pelanggaran_sesi_memakai_snapshot(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi(3);
        $sesi = $this->buatSesi($ujianResmi, $slotResmi, $peserta, [
            'batas_pelanggaran' => 3,
        ]);

        $ujianResmi->programTes->update(['batas_pelanggaran' => 5]);

        $this->assertSame(3, $sesi->fresh()->batasPelanggaranMaksimum());
    }

    public function test_detail_sesi_tidak_mengirim_kunci_jawaban(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi();
        $sesi = $this->buatSesi($ujianResmi, $slotResmi, $peserta);

        $soal = Soal::firstOrFail();
        Jawaban::create([
            'sesi_ujian_id' => $sesi->id,
            'soal_id' => $soal->id,
            'teks_jawaban' => 'A',
        ]);

        $page = $this->get(route('pengawas.sesi.detail', $sesi->id))->assertOk()->inertiaPage();

        $this->assertArrayNotHasKey('jawaban', $page['props']['sesiUjian']);
        $this->assertArrayNotHasKey('kunci_jawaban', $page['props']['sesiUjian']);
    }

    public function test_hentikan_sesi_hanya_untuk_sesi_berjalan(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi();
        $sesiBerjalan = $this->buatSesi($ujianResmi, $slotResmi, $peserta, [
            'status' => StatusSesi::IN_PROGRESS,
            'diserahkan_pada' => null,
        ]);

        $this->post(route('pengawas.sesi.hentikan', $sesiBerjalan->id), [
            'alasan' => 'Pelanggaran berat.',
        ])->assertRedirect();

        $sesiBerjalan->refresh();
        $this->assertSame(StatusSesi::TERMINATED, $sesiBerjalan->status);
        $this->assertTrue($sesiBerjalan->ditandai);

        ['ujian' => $ujianSubmitted, 'slot' => $slotSubmitted] = $this->buatUjianResmi();
        $sesiSubmitted = $this->buatSesi($ujianSubmitted, $slotSubmitted, $peserta);

        $this->post(route('pengawas.sesi.hentikan', $sesiSubmitted->id), [
            'alasan' => 'Tidak boleh.',
        ])->assertSessionHas('error');

        $this->assertSame(StatusSesi::SUBMITTED, $sesiSubmitted->fresh()->status);
    }

    public function test_alasan_penghentian_sesi_disaring_dari_html(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi();
        $sesiBerjalan = $this->buatSesi($ujianResmi, $slotResmi, $peserta, [
            'status' => StatusSesi::IN_PROGRESS,
            'diserahkan_pada' => null,
        ]);

        $this->post(route('pengawas.sesi.hentikan', $sesiBerjalan->id), [
            'alasan' => '<script>alert("x")</script> Pelanggaran <b>berat</b>',
        ])->assertRedirect();

        $alasan = (string) $sesiBerjalan->fresh()->alasan_penghentian;

        $this->assertStringNotContainsString('<script>', $alasan);
        $this->assertStringNotContainsString('<b>', $alasan);
        $this->assertStringContainsString('Pelanggaran', $alasan);
    }

    public function test_review_sah_menerbitkan_sertifikat_dan_mengunci_keputusan(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi();
        $sesi = $this->buatSesi($ujianResmi, $slotResmi, $peserta, [
            'ditandai' => true,
            'alasan_penandaan' => 'Pelanggaran mencapai 3 strike.',
            'jumlah_pelanggaran' => 3,
        ]);

        $this->post(route('pengawas.sesi.tinjauan', $sesi->id), [
            'status_tinjauan' => 'sah',
            'catatan_tinjauan' => 'Pelanggaran tidak terbukti.',
        ])->assertRedirect();

        $sesi->refresh();
        $this->assertSame('sah', $sesi->status_tinjauan);
        $this->assertNotNull($sesi->ditinjau_pada);
        $this->assertDatabaseHas('sertifikat', [
            'sesi_ujian_id' => $sesi->id,
            'status' => StatusSertifikat::AKTIF->value,
        ]);

        $this->post(route('pengawas.sesi.tinjauan', $sesi->id), [
            'status_tinjauan' => 'dibatalkan',
            'catatan_tinjauan' => 'Coba ubah.',
        ])->assertSessionHasErrors('status_tinjauan');

        $this->assertSame('sah', $sesi->fresh()->status_tinjauan);
    }

    public function test_review_sah_tetap_tersimpan_jika_penerbitan_sertifikat_gagal(): void
    {
        $this->masukSebagai('admin');
        Pengaturan::atur('certificate_number_format', '{nomor}');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi();
        $sesi = $this->buatSesi($ujianResmi, $slotResmi, $peserta, [
            'ditandai' => true,
            'jumlah_pelanggaran' => 3,
        ]);

        $this->post(route('pengawas.sesi.tinjauan', $sesi->id), [
            'status_tinjauan' => 'sah',
            'catatan_tinjauan' => 'Pelanggaran tidak terbukti.',
        ])->assertRedirect()->assertSessionHas('success');

        $sesi->refresh();
        $this->assertSame('sah', $sesi->status_tinjauan);
        $this->assertNotNull($sesi->sertifikat_gagal_pada);
        $this->assertNotNull($sesi->sertifikat_error);
        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_review_ujian_ulang_mencabut_sertifikat(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi();
        $sesi = $this->buatSesi($ujianResmi, $slotResmi, $peserta, [
            'ditandai' => true,
            'jumlah_pelanggaran' => 3,
        ]);

        $sertifikat = Sertifikat::create([
            'sesi_ujian_id' => $sesi->id,
            'nomor_sertifikat' => 'UJI-'.uniqid(),
            'diterbitkan_pada' => now(),
            'berlaku_hingga' => now()->addYear()->toDateString(),
        ]);

        $this->post(route('pengawas.sesi.tinjauan', $sesi->id), [
            'status_tinjauan' => 'ujian_ulang',
            'catatan_tinjauan' => 'Peserta harus mengulang.',
        ])->assertRedirect();

        $sertifikat->refresh();
        $this->assertSame(StatusSertifikat::DICABUT, $sertifikat->status);
        $this->assertNotNull($sertifikat->alasan_pencabutan);
        $this->assertSame('ujian_ulang', $sesi->fresh()->status_tinjauan);
    }

    public function test_review_menolak_sesi_tanpa_tanda_tinjauan(): void
    {
        $this->masukSebagai('admin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi();
        $sesi = $this->buatSesi($ujianResmi, $slotResmi, $peserta);

        $this->post(route('pengawas.sesi.tinjauan', $sesi->id), [
            'status_tinjauan' => 'sah',
        ])->assertSessionHasErrors('status_tinjauan');

        $this->assertNull($sesi->fresh()->status_tinjauan);
    }

    public function test_superadmin_dapat_mengoreksi_dan_membatalkan_pendaftaran_ujian_ulang(): void
    {
        $this->masukSebagai('superadmin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi();
        ['ujian' => $ujianUlang, 'slot' => $slotUlang] = $this->buatUjianResmi();
        $sesi = $this->buatSesi($ujianResmi, $slotResmi, $peserta, [
            'ditandai' => true,
            'jumlah_pelanggaran' => 3,
            'status_tinjauan' => 'ujian_ulang',
            'ditinjau_pada' => now(),
            'peninjau_id' => Pengguna::where('email', 'admin@toefl.test')->value('id'),
        ]);

        $pendaftaran = PendaftaranUjian::create([
            'slot_ujian_id' => $slotUlang->id,
            'retake_dari_sesi_id' => $sesi->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::PENDING,
        ]);

        $this->post(route('admin.pengawasan.sesi.koreksi', $sesi->id), [
            'status_tinjauan' => 'sah',
            'catatan_koreksi' => 'Keputusan sebelumnya keliru.',
        ])->assertRedirect();

        $this->assertSame('sah', $sesi->fresh()->status_tinjauan);
        $this->assertSame(StatusPendaftaranUjian::CANCELLED, $pendaftaran->fresh()->status);
    }

    public function test_koreksi_ditolak_jika_ujian_ulang_sudah_dimulai(): void
    {
        $this->masukSebagai('superadmin');

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi();
        ['ujian' => $ujianUlang, 'slot' => $slotUlang] = $this->buatUjianResmi();

        $sesi = $this->buatSesi($ujianResmi, $slotResmi, $peserta, [
            'ditandai' => true,
            'jumlah_pelanggaran' => 3,
            'status_tinjauan' => 'ujian_ulang',
            'ditinjau_pada' => now(),
            'peninjau_id' => Pengguna::where('email', 'admin@toefl.test')->value('id'),
        ]);

        PendaftaranUjian::create([
            'slot_ujian_id' => $slotUlang->id,
            'retake_dari_sesi_id' => $sesi->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $this->buatSesi($ujianUlang, $slotUlang, $peserta, [
            'status' => StatusSesi::IN_PROGRESS,
            'diserahkan_pada' => null,
            'ditandai' => false,
        ]);

        $this->post(route('admin.pengawasan.sesi.koreksi', $sesi->id), [
            'status_tinjauan' => 'sah',
            'catatan_koreksi' => 'Coba koreksi.',
        ])->assertSessionHasErrors('status_tinjauan');

        $this->assertSame('ujian_ulang', $sesi->fresh()->status_tinjauan);
    }

    public function test_sesi_ujian_ulang_dikenali_untuk_pendaftaran_retake(): void
    {
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi();

        $sesi = $this->buatSesi($ujianResmi, $slotResmi, $peserta, [
            'ditandai' => true,
            'status_tinjauan' => 'ujian_ulang',
            'ditinjau_pada' => now(),
        ]);

        $repo = app(SesiUjianRepositoryInterface::class);

        $this->assertSame(
            $sesi->id,
            $repo->sesiUjianUlangUntukPendaftaran(
                $peserta->id,
                $ujianResmi->program_tes_id,
            )?->id,
        );

        PendaftaranUjian::create([
            'slot_ujian_id' => $slotResmi->id,
            'retake_dari_sesi_id' => $sesi->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::PENDING,
        ]);

        $this->assertNull($repo->sesiUjianUlangUntukPendaftaran(
            $peserta->id,
            $ujianResmi->program_tes_id,
        ));
    }

    public function test_hasil_yang_dibatalkan_tidak_dapat_dibuka_peserta(): void
    {
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();

        ['ujian' => $ujianResmi, 'slot' => $slotResmi] = $this->buatUjianResmi();
        $sesi = $this->buatSesi($ujianResmi, $slotResmi, $peserta, [
            'status_tinjauan' => 'dibatalkan',
            'ditinjau_pada' => now(),
        ]);

        $this->actingAs($peserta)
            ->get(route('ujian.hasil', $sesi->id))
            ->assertRedirect(route('ujian.riwayat'))
            ->assertSessionHas('error');
    }
}
