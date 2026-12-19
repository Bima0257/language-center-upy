<?php

namespace Tests\Feature\Ujian;

use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodePendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\ProgramStudi;
use App\Models\ProgramTes;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class UjianResmiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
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
     * @param  array<int, string>  $programStudiIds
     */
    private function buatUjian(
        string $mode = ModeUjian::OFFICIAL->value,
        string $lingkup = 'umum',
        array $programStudiIds = [],
    ): Ujian {
        $ujian = Ujian::create([
            'program_tes_id' => ProgramTes::where('nama', 'EPT')->firstOrFail()->id,
            'judul' => 'Ujian '.strtoupper($mode).' '.uniqid(),
            'deskripsi' => '<p>Deskripsi ujian resmi</p>',
            'mode' => $mode,
            'lingkup' => $lingkup,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        if ($programStudiIds !== []) {
            $ujian->programStudi()->sync($programStudiIds);
        }

        return $ujian;
    }

    private function buatPeriode(Ujian $ujian, bool $pendaftaranAktif = true): PeriodeUjian
    {
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode '.$ujian->judul,
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
            'aktif' => true,
        ]);

        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periode->id,
            'nama' => 'Pendaftaran '.$ujian->judul,
            'tanggal_dibuka' => now()->subDay()->toDateString(),
            'jam_dibuka' => now()->subDay()->format('H:i:s'),
            'tanggal_ditutup' => now()->addDays(2)->toDateString(),
            'jam_ditutup' => now()->addDays(2)->format('H:i:s'),
            'aktif' => $pendaftaranAktif,
        ]);

        SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => now()->addDay()->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        return $periode;
    }

    private function buatPeriodeDenganJadwal(
        Ujian $ujian,
        string $judul,
        string $tanggalMulai,
        string $tanggalSelesai,
        string $tanggalSlot,
        string $waktuMulai = '08:00:00',
        string $waktuSelesai = '10:00:00',
    ): PeriodeUjian {
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => $judul,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'aktif' => true,
        ]);

        SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => $tanggalSlot,
            'waktu_mulai' => $waktuMulai,
            'waktu_selesai' => $waktuSelesai,
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        return $periode;
    }

    private function bukaPendaftaran(
        PeriodeUjian $periode,
        string $tanggalDibuka,
        string $tanggalDitutup,
    ): void {
        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periode->id,
            'nama' => 'Pendaftaran '.$periode->judul,
            'tanggal_dibuka' => $tanggalDibuka,
            'jam_dibuka' => '00:00:00',
            'tanggal_ditutup' => $tanggalDitutup,
            'jam_ditutup' => '23:59:59',
            'aktif' => true,
        ]);
    }

    public function test_peserta_dapat_membuka_halaman_ujian_resmi(): void
    {
        $this->masukSebagai('peserta');
        $ujian = $this->buatUjian();
        $periode = $this->buatPeriode($ujian);

        $page = $this->get('/ujian/resmi')->assertOk()->inertiaPage();

        $this->assertSame('Ujian/Resmi/index', $page['component']);

        $periodeData = collect($page['props']['periodeUjian'])->firstWhere('id', $periode->id);

        $this->assertNotNull($periodeData);
        $this->assertSame('<p>Deskripsi ujian resmi</p>', $periodeData['ujian']['deskripsi']);
        $this->assertSame(60, $periodeData['ujian']['durasi_menit']);
    }

    public function test_halaman_ujian_resmi_membawa_pelaksanaan_offline(): void
    {
        $this->masukSebagai('peserta');
        $ujian = $this->buatUjian();
        $ujian->update(['pelaksanaan' => 'offline', 'durasi_menit' => 60]);
        $periode = $this->buatPeriode($ujian);

        $page = $this->get('/ujian/resmi')->assertOk()->inertiaPage();
        $periodeData = collect($page['props']['periodeUjian'])->firstWhere('id', $periode->id);

        $this->assertNotNull($periodeData);
        $this->assertSame('offline', $periodeData['ujian']['pelaksanaan']);
        $this->assertSame(60, $periodeData['ujian']['durasi_menit']);
    }

    public function test_urutan_ujian_resmi_memprioritaskan_pendaftaran_dibuka_dan_jadwal_terdekat(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 10:00:00'));

        $peserta = $this->masukSebagai('peserta');

        $ujianDekat = $this->buatUjian();
        $periodeDekat = $this->buatPeriodeDenganJadwal(
            $ujianDekat,
            'Pendaftaran Dekat',
            '2026-12-20',
            '2026-12-31',
            '2026-12-22',
        );
        $this->bukaPendaftaran($periodeDekat, '2026-12-18', '2026-12-30');

        $ujianJauh = $this->buatUjian();
        $periodeJauh = $this->buatPeriodeDenganJadwal(
            $ujianJauh,
            'Pendaftaran Jauh',
            '2026-12-20',
            '2027-01-10',
            '2027-01-02',
        );
        $this->bukaPendaftaran($periodeJauh, '2026-12-18', '2026-12-30');

        $ujianTutup = $this->buatUjian();
        $periodeTutup = $this->buatPeriodeDenganJadwal(
            $ujianTutup,
            'Pendaftaran Tutup',
            '2026-12-10',
            '2027-01-10',
            '2027-01-05',
        );
        $slotTutup = $periodeTutup->slotUjian()->firstOrFail();
        PendaftaranUjian::create([
            'slot_ujian_id' => $slotTutup->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $page = $this->get('/ujian/resmi')->assertOk()->inertiaPage();
        $ids = collect($page['props']['periodeUjian'])->pluck('id')->values()->all();

        $posisiDekat = array_search($periodeDekat->id, $ids, true);
        $posisiJauh = array_search($periodeJauh->id, $ids, true);
        $posisiTutup = array_search($periodeTutup->id, $ids, true);

        $this->assertIsInt($posisiDekat);
        $this->assertIsInt($posisiJauh);
        $this->assertIsInt($posisiTutup);
        $this->assertLessThan($posisiJauh, $posisiDekat);
        $this->assertLessThan($posisiTutup, $posisiJauh);
    }

    public function test_ujian_yang_bisa_dimulai_diprioritaskan_di_atas_pendaftaran_terbuka(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 09:10:00'));

        $peserta = $this->masukSebagai('peserta');

        $ujianAktif = $this->buatUjian();
        $periodeAktif = $this->buatPeriodeDenganJadwal(
            $ujianAktif,
            'Ujian Aktif Sekarang',
            '2026-12-19',
            '2026-12-19',
            '2026-12-19',
            '09:00:00',
            '11:00:00',
        );
        $slotAktif = $periodeAktif->slotUjian()->firstOrFail();
        PendaftaranUjian::create([
            'slot_ujian_id' => $slotAktif->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $ujianTerbuka = $this->buatUjian();
        $periodeTerbuka = $this->buatPeriodeDenganJadwal(
            $ujianTerbuka,
            'Pendaftaran Terbuka',
            '2026-12-22',
            '2026-12-31',
            '2026-12-25',
        );
        $this->bukaPendaftaran($periodeTerbuka, '2026-12-18', '2026-12-31');

        $page = $this->get('/ujian/resmi')->assertOk()->inertiaPage();
        $ids = collect($page['props']['periodeUjian'])->pluck('id')->values()->all();

        $posisiAktif = array_search($periodeAktif->id, $ids, true);
        $posisiTerbuka = array_search($periodeTerbuka->id, $ids, true);

        $this->assertIsInt($posisiAktif);
        $this->assertIsInt($posisiTerbuka);
        $this->assertLessThan($posisiTerbuka, $posisiAktif);
    }

    public function test_halaman_ujian_resmi_tidak_menampilkan_tryout(): void
    {
        $this->masukSebagai('peserta');
        $tryout = $this->buatUjian(ModeUjian::TRYOUT->value);
        $periodeTryout = $this->buatPeriode($tryout);
        $ujianResmi = $this->buatUjian();
        $periodeResmi = $this->buatPeriode($ujianResmi);

        $page = $this->get('/ujian/resmi')->assertOk()->inertiaPage();
        $ids = collect($page['props']['periodeUjian'])->pluck('id');

        $this->assertTrue($ids->contains($periodeResmi->id));
        $this->assertFalse($ids->contains($periodeTryout->id));
    }

    public function test_halaman_ujian_resmi_hanya_menampilkan_ujian_resmi_sesuai_prodi(): void
    {
        $this->masukSebagai('peserta');
        $prodiLain = ProgramStudi::where('kode', 'TI')->firstOrFail();
        $ujian = $this->buatUjian(ModeUjian::OFFICIAL->value, 'prodi', [$prodiLain->id]);
        $periode = $this->buatPeriode($ujian);

        $page = $this->get('/ujian/resmi')->assertOk()->inertiaPage();

        $this->assertFalse(collect($page['props']['periodeUjian'])->contains(
            fn (array $item): bool => $item['id'] === $periode->id,
        ));
    }

    public function test_halaman_ujian_resmi_menampilkan_status_pendaftaran_peserta(): void
    {
        $peserta = $this->masukSebagai('peserta');
        $ujian = $this->buatUjian();
        $periode = $this->buatPeriode($ujian);
        $slot = $periode->slotUjian()->firstOrFail();

        PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $page = $this->get('/ujian/resmi')->assertOk()->inertiaPage();
        $periodeData = collect($page['props']['periodeUjian'])->firstWhere('id', $periode->id);

        $this->assertNotNull($periodeData);
        $this->assertSame($slot->id, $periodeData['slot_ujian'][0]['id']);
        $this->assertSame('approved', $periodeData['slot_ujian'][0]['pendaftaran_status']);
    }

    public function test_halaman_ujian_resmi_membawa_status_sesi_terakhir_peserta(): void
    {
        $peserta = $this->masukSebagai('peserta');
        $ujian = $this->buatUjian();
        $periode = $this->buatPeriode($ujian);
        $slot = $periode->slotUjian()->firstOrFail();

        PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $sesi = SesiUjian::create([
            'slot_ujian_id' => $slot->id,
            'ujian_id' => $ujian->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => now(),
        ]);

        $page = $this->get('/ujian/resmi')->assertOk()->inertiaPage();
        $periodeData = collect($page['props']['periodeUjian'])->firstWhere('id', $periode->id);
        $slotData = $periodeData['slot_ujian'][0];

        $this->assertSame($sesi->id, $slotData['sesi_terakhir_id']);
        $this->assertSame('submitted', $slotData['sesi_terakhir_status']);
        $this->assertSame($sesi->id, $slotData['sesi_periode_id']);
        $this->assertSame('submitted', $slotData['sesi_periode_status']);
    }

    public function test_periode_tetap_tampil_saat_pendaftaran_nonaktif_bila_peserta_terdaftar(): void
    {
        $peserta = $this->masukSebagai('peserta');
        $ujian = $this->buatUjian();
        $periode = $this->buatPeriode($ujian, pendaftaranAktif: false);
        $slot = $periode->slotUjian()->firstOrFail();

        $ujianTanpaPendaftaran = $this->buatUjian();
        $periodeTanpaPendaftaran = $this->buatPeriode($ujianTanpaPendaftaran, pendaftaranAktif: false);

        PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $page = $this->get('/ujian/resmi')->assertOk()->inertiaPage();
        $ids = collect($page['props']['periodeUjian'])->pluck('id');

        $this->assertTrue($ids->contains($periode->id));
        $this->assertFalse($ids->contains($periodeTanpaPendaftaran->id));
    }

    public function test_admin_tidak_dapat_membuka_halaman_ujian_resmi(): void
    {
        $this->masukSebagai('admin');

        $this->get('/ujian/resmi')->assertForbidden();
    }

    public function test_status_pendaftaran_aktif_lintas_periode_dikirim_ke_frontend(): void
    {
        $peserta = $this->masukSebagai('peserta');
        $ujian = $this->buatUjian();
        $periodeA = $this->buatPeriode($ujian);
        $periodeB = $this->buatPeriode($ujian);
        $slotA = $periodeA->slotUjian()->firstOrFail();

        PendaftaranUjian::create([
            'slot_ujian_id' => $slotA->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $halamanResmi = $this->get('/ujian/resmi')->assertOk()->inertiaPage();
        $this->assertTrue(collect($halamanResmi['props']['ujianDenganPendaftaranAktif'])->contains($ujian->id));

        $halamanJadwal = $this->get('/ujian/jadwal?program_tes_id='.$ujian->program_tes_id
            .'&ujian_id='.$ujian->id
            .'&periode_ujian_id='.$periodeB->id)
            ->assertOk()
            ->inertiaPage();
        $this->assertTrue(collect($halamanJadwal['props']['ujianDenganPendaftaranAktif'])->contains($ujian->id));
    }
}
