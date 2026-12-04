<?php

namespace Tests\Feature\Dasbor;

use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DasborTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagai(string $peran): Pengguna
    {
        $pengguna = Pengguna::where('email', $peran.'@toefl.test')->first();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dasbor')->assertRedirect('/login');
    }

    public function test_admin_dapat_mengakses_dasbor(): void
    {
        $this->masukSebagai('admin');

        $this->get('/dasbor')->assertOk();
    }

    public function test_admin_dapat_mengakses_dasbor_konten(): void
    {
        $this->masukSebagai('admin');

        $this->get('/dasbor')->assertOk();
    }

    public function test_admin_dasbor_memuat_widget_baru(): void
    {
        $this->masukSebagai('admin');

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();

        $this->assertArrayHasKey('jumlahPendaftaranPending', $page['props']);
        $this->assertArrayHasKey('jumlahSertifikatBulanIni', $page['props']);
        $this->assertArrayHasKey('jadwalMendatang', $page['props']);
        $this->assertArrayHasKey('sesiDitandaiTerbaru', $page['props']);
        $this->assertArrayHasKey('aktivitasTerbaru', $page['props']);
        $this->assertArrayHasKey('ringkasanKelulusan', $page['props']);
        $this->assertArrayHasKey('trenKelulusan', $page['props']);
        $this->assertCount(6, $page['props']['trenKelulusan']['labels']);
        $this->assertCount(6, $page['props']['trenKelulusan']['lulus']);
        $this->assertCount(6, $page['props']['trenKelulusan']['persentase']);
    }

    public function test_admin_dasbor_menghitung_kelulusan_ujian_resmi(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $periode = PeriodeUjian::firstOrFail();

        $halamanAwal = $this->get('/dasbor')->assertOk()->inertiaPage();
        $ringkasanAwal = $halamanAwal['props']['ringkasanKelulusan'];

        $slot = SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => now()->subHour()->format('H:i:s'),
            'waktu_selesai' => now()->addHour()->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        SesiUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subMinutes(30),
            'diserahkan_pada' => now(),
            'lulus' => true,
        ]);

        $halamanAkhir = $this->get('/dasbor')->assertOk()->inertiaPage();
        $ringkasanAkhir = $halamanAkhir['props']['ringkasanKelulusan'];

        $this->assertSame($ringkasanAwal['total'] + 1, $ringkasanAkhir['total']);
        $this->assertSame($ringkasanAwal['lulus'] + 1, $ringkasanAkhir['lulus']);
        $this->assertSame(
            (int) round(($ringkasanAkhir['lulus'] / $ringkasanAkhir['total']) * 100),
            $ringkasanAkhir['persentase'],
        );
    }

    public function test_admin_dasbor_menghitung_pendaftaran_pending(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $slot = SlotUjian::whereDate('tanggal', '>=', now()->toDateString())
            ->whereDoesntHave('pendaftaranUjian', fn ($query) => $query->where('pengguna_id', $peserta->id))
            ->firstOrFail();

        PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::PENDING,
            'lokasi_bukti_pembayaran' => 'payments/dashboard.png',
        ]);

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();

        $this->assertSame(
            PendaftaranUjian::where('status', StatusPendaftaranUjian::PENDING)->count(),
            $page['props']['jumlahPendaftaranPending'],
        );
    }

    public function test_admin_dasbor_menampilkan_jadwal_dan_sesi_ditinjau(): void
    {
        $this->masukSebagai('admin');
        activity()->event('created')->log('Aktivitas dashboard test');

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();

        $this->assertNotEmpty($page['props']['jadwalMendatang']);
        $this->assertArrayHasKey('ujian', $page['props']['jadwalMendatang'][0]);
        $this->assertArrayHasKey('pendaftar', $page['props']['jadwalMendatang'][0]);
        $this->assertNotEmpty($page['props']['sesiDitandaiTerbaru']);
        $this->assertArrayHasKey('jumlah_pelanggaran', $page['props']['sesiDitandaiTerbaru'][0]);
        $this->assertNotEmpty($page['props']['aktivitasTerbaru']);
        $this->assertSame('Aktivitas dashboard test', $page['props']['aktivitasTerbaru'][0]['description']);
    }

    public function test_mahasiswa_dapat_mengakses_dasbor(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/dasbor')->assertOk();
    }

    public function test_dasbor_peserta_memuat_daftar_demo_ujian(): void
    {
        $this->masukSebagai('peserta');

        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();
        $page = $this->get('/dasbor')->assertOk()->inertiaPage();
        $demo = collect($page['props']['ujianDemo'])->firstWhere('id', $ujian->id);

        $this->assertNotNull($demo);
        $this->assertSame($ujian->judul, $demo['judul']);
        $this->assertSame('EPT', $demo['program_tes']['nama']);
        $this->assertSame(
            (int) $ujian->partUjian()->sum('jumlah_soal'),
            $demo['total_soal'],
        );
    }

    public function test_dasbor_peserta_memuat_statistik_dan_jadwal_mendatang(): void
    {
        $peserta = $this->masukSebagai('peserta');
        $ujianTryout = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();
        $slotUjian = SlotUjian::whereDate('tanggal', '>=', now()->toDateString())->firstOrFail();

        PendaftaranUjian::create([
            'slot_ujian_id' => $slotUjian->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        SesiUjian::create([
            'ujian_id' => $ujianTryout->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => now(),
            'skor_total' => 80,
            'skor_total_maksimum' => 100,
        ]);

        $sesiResmi = SesiUjian::create([
            'slot_ujian_id' => $slotUjian->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => now(),
            'skor_total' => 60,
            'skor_total_maksimum' => 100,
        ]);

        Sertifikat::create([
            'sesi_ujian_id' => $sesiResmi->id,
            'nomor_sertifikat' => '001/UJI/'.now()->format('Y'),
            'diterbitkan_pada' => now(),
            'berlaku_hingga' => now()->addYear(),
        ]);

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();

        $this->assertSame(1, $page['props']['statistik']['tryoutSelesai']);
        $this->assertSame(1, $page['props']['statistik']['ujianResmiSelesai']);
        $this->assertEquals(70.0, $page['props']['statistik']['rataRataSkor']);
        $this->assertSame(1, $page['props']['statistik']['jumlahSertifikat']);
        $this->assertNotEmpty($page['props']['ujianMendatang']);
        $this->assertArrayHasKey('judul', $page['props']['ujianMendatang'][0]);
    }

    public function test_dasbor_mahasiswa_dengan_waktu_slot_memuat_detik(): void
    {
        $programTes = ProgramTes::firstOrCreate(['nama' => 'EPT'], [
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);

        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Test Carbon',
            'deskripsi' => 'Regression test',
            'mode' => 'tryout',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Slot Carbon',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDay(),
            'aktif' => true,
        ]);

        SlotUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => now()->subMinutes(5)->format('H:i:s'),
            'waktu_selesai' => now()->addHours(2)->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        $this->masukSebagai('peserta');

        $this->get('/dasbor')->assertOk();
    }
}
