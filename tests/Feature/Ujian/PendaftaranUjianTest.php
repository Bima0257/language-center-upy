<?php

namespace Tests\Feature\Ujian;

use App\Enums\LingkupUjian;
use App\Enums\ModeUjian;
use App\Enums\PelaksanaanUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Models\BankSoal;
use App\Models\PartUjian;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodePendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\ProgramStudi;
use App\Models\ProgramTes;
use App\Models\Role;
use App\Models\Section;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Soal;
use App\Models\Ujian;
use App\Modules\PendaftaranUjian\Actions\TandaiPendaftaranKedaluwarsa as TandaiPendaftaranKedaluwarsaAction;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use App\Support\BatasUnggahan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PendaftaranUjianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Storage::fake('local');
        Storage::fake('public');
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

    private function buatSlot(string $mode, Carbon $tanggal, int $kapasitas = 30): SlotUjian
    {
        $programTes = ProgramTes::firstOrFail();
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Pendaftaran '.strtoupper($mode),
            'mode' => $mode,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Pendaftaran '.strtoupper($mode),
            'tanggal_mulai' => $tanggal->copy()->subDay()->toDateString(),
            'tanggal_selesai' => $tanggal->copy()->addDay()->toDateString(),
            'aktif' => true,
        ]);
        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periode->id,
            'nama' => 'Pendaftaran '.strtoupper($mode),
            'tanggal_dibuka' => now()->subDay()->toDateString(),
            'jam_dibuka' => now()->subDay()->format('H:i:s'),
            'tanggal_ditutup' => now()->addDays(2)->toDateString(),
            'jam_ditutup' => now()->addDays(2)->format('H:i:s'),
            'aktif' => true,
        ]);

        return SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => $tanggal->toDateString(),
            'waktu_mulai' => $tanggal->format('H:i:s'),
            'waktu_selesai' => $tanggal->copy()->addHours(2)->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => $kapasitas,
            'aktif' => true,
        ]);
    }

    private function buatSlotOffline(Carbon $tanggal, int $kapasitas = 30): SlotUjian
    {
        $programTes = ProgramTes::firstOrFail();
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Offline '.uniqid(),
            'mode' => ModeUjian::OFFICIAL->value,
            'pelaksanaan' => PelaksanaanUjian::OFFLINE->value,
            'durasi_menit' => 90,
            'aktif' => true,
        ]);
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Offline '.strtoupper(uniqid()),
            'tanggal_mulai' => $tanggal->copy()->subDay()->toDateString(),
            'tanggal_selesai' => $tanggal->copy()->addDay()->toDateString(),
            'aktif' => true,
        ]);
        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periode->id,
            'nama' => 'Pendaftaran '.$periode->judul,
            'tanggal_dibuka' => now()->subDay()->toDateString(),
            'jam_dibuka' => now()->subDay()->format('H:i:s'),
            'tanggal_ditutup' => now()->addDays(2)->toDateString(),
            'jam_ditutup' => now()->addDays(2)->format('H:i:s'),
            'aktif' => true,
        ]);

        return SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => $tanggal->toDateString(),
            'waktu_mulai' => $tanggal->format('H:i:s'),
            'waktu_selesai' => $tanggal->copy()->addHours(2)->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => $kapasitas,
            'aktif' => true,
        ]);
    }

    /**
     * @return array{0: PeriodeUjian, 1: SlotUjian}
     */
    private function buatPeriodeUjianUji(
        string $judul,
        string $tanggalMulai,
        string $tanggalSelesai,
        string $tanggalSlot,
        string $tanggalDibuka,
        string $tanggalDitutup,
        string $waktuMulai = '08:00:00',
        string $waktuSelesai = '10:00:00',
    ): array {
        $programTes = ProgramTes::firstOrFail();
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian '.$judul.' '.uniqid(),
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => $judul,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'aktif' => true,
        ]);
        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periode->id,
            'nama' => 'Pendaftaran '.$judul,
            'tanggal_dibuka' => $tanggalDibuka,
            'jam_dibuka' => '00:00:00',
            'tanggal_ditutup' => $tanggalDitutup,
            'jam_ditutup' => '23:59:59',
            'aktif' => true,
        ]);
        $slot = SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => $tanggalSlot,
            'waktu_mulai' => $waktuMulai,
            'waktu_selesai' => $waktuSelesai,
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        return [$periode, $slot];
    }

    private function buatPendaftaran(
        SlotUjian $slot,
        Pengguna $pengguna,
        StatusPendaftaranUjian $status = StatusPendaftaranUjian::PENDING,
        ?string $buktiPembayaran = 'bukti/test.png',
    ): PendaftaranUjian {
        return PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $pengguna->id,
            'status' => $status,
            'lokasi_bukti_pembayaran' => $buktiPembayaran,
        ]);
    }

    private function buatUjianTryout(string $lingkup = 'umum'): Ujian
    {
        $programTes = ProgramTes::firstOrFail();

        return Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Tryout '.strtoupper($lingkup),
            'mode' => ModeUjian::TRYOUT->value,
            'lingkup' => $lingkup,
            'durasi_menit' => 120,
            'aktif' => true,
        ]);
    }

    private function lengkapiSoalUjian(Ujian $ujian): void
    {
        $bankSoal = BankSoal::where('program_tes_id', $ujian->program_tes_id)->firstOrFail();

        foreach ([['Reading', 1], ['Listening', 2]] as [$namaSection, $urutan]) {
            $section = Section::where('program_tes_id', $ujian->program_tes_id)
                ->where('nama', $namaSection)
                ->firstOrFail();

            $part = PartUjian::create([
                'ujian_id' => $ujian->id,
                'bank_soal_id' => $bankSoal->id,
                'section_id' => $section->id,
                'judul' => $namaSection,
                'urutan' => $urutan,
                'jumlah_soal' => 1,
            ]);

            $part->soalPartUjian()->create([
                'soal_id' => Soal::create([
                    'bank_soal_id' => $bankSoal->id,
                    'section_id' => $section->id,
                    'teks_soal' => 'Soal '.$namaSection,
                    'pilihan_a' => 'A',
                    'pilihan_b' => 'B',
                    'pilihan_c' => 'C',
                    'pilihan_d' => 'D',
                    'kunci_jawaban' => 'A',
                    'urutan' => 1,
                ])->id,
                'urutan' => 1,
            ]);
        }
    }

    public function test_admin_dapat_membuka_manajemen_pendaftaran(): void
    {
        $this->masukSebagai('admin');

        $this->get('/admin/pendaftaran-ujian')->assertOk();
    }

    public function test_mahasiswa_tidak_dapat_membuka_manajemen_pendaftaran_admin(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/pendaftaran-ujian')->assertForbidden();
    }

    public function test_admin_mengelola_dan_superadmin_menghapus_periode_pendaftaran(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $periodePendaftaran = $slot->periodeUjian->periodePendaftaran;

        $rootPage = $this->get('/admin/pendaftaran-ujian?program_tes_id='.$slot->periodeUjian->ujian->program_tes_id)
            ->assertOk()
            ->inertiaPage();
        $this->assertArrayHasKey('periodeUjian', $rootPage['props']);
        $baris = collect($rootPage['props']['periodePendaftaranUjian']['data'])
            ->firstWhere('id', $periodePendaftaran->id);
        $this->assertNotNull($baris);
        $this->assertSame(1, $baris['slot_ujian_count']);
        $this->assertNotNull($baris['periode_ujian']['tanggal_mulai']);
        $this->assertArrayHasKey('catatan', $baris);

        $catatanHtml = '<p><strong>Catatan baru</strong> pembayaran</p>';

        $this->put('/admin/pendaftaran-ujian/'.$periodePendaftaran->id, [
            'nama' => 'Periode Pendaftaran Diperbarui',
            'tanggal_dibuka' => now()->subDay()->format('Y-m-d'),
            'jam_dibuka' => now()->subDay()->format('H:i'),
            'tanggal_ditutup' => now()->addDays(2)->format('Y-m-d'),
            'jam_ditutup' => now()->addDays(2)->format('H:i'),
            'aktif' => true,
            'catatan' => $catatanHtml,
        ])->assertRedirect();
        $this->assertDatabaseHas('periode_pendaftaran_ujian', [
            'id' => $periodePendaftaran->id,
            'nama' => 'Periode Pendaftaran Diperbarui',
            'catatan' => $catatanHtml,
        ]);

        $detailPage = $this->get('/admin/pendaftaran-ujian?program_tes_id='.$slot->periodeUjian->ujian->program_tes_id)
            ->assertOk()
            ->inertiaPage();
        $barisDiperbarui = collect($detailPage['props']['periodePendaftaranUjian']['data'])
            ->firstWhere('id', $periodePendaftaran->id);
        $this->assertSame($catatanHtml, $barisDiperbarui['catatan']);

        $this->delete('/admin/pendaftaran-ujian/'.$periodePendaftaran->id)->assertForbidden();

        $this->post('/logout');
        $this->masukSebagai('superadmin');
        $this->delete('/admin/pendaftaran-ujian/'.$periodePendaftaran->id)->assertRedirect();
        $this->assertDatabaseMissing('periode_pendaftaran_ujian', ['id' => $periodePendaftaran->id]);
    }

    public function test_admin_dapat_membuat_periode_pendaftaran_dengan_tanggal_dan_jam_terpisah(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::firstOrFail();
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Periode Pendaftaran Baru',
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $this->lengkapiSoalUjian($ujian);
        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Untuk Pendaftaran Baru',
            'tanggal_mulai' => now()->addDays(30)->toDateString(),
            'tanggal_selesai' => now()->addDays(32)->toDateString(),
            'aktif' => true,
        ]);

        $urlDaftar = '/admin/pendaftaran-ujian?program_tes_id='.$programTes->id.'&f_program_tes_id='.$programTes->id.'&per_page=15';

        $this->from($urlDaftar)->post('/admin/pendaftaran-ujian', [
            'periode_ujian_id' => $periodeUjian->id,
            'nama' => 'Pendaftaran Baru',
            'tanggal_dibuka' => '2027-01-10',
            'jam_dibuka' => '08:30',
            'tanggal_ditutup' => '2027-01-12',
            'jam_ditutup' => '16:00',
            'aktif' => true,
        ])->assertRedirect($urlDaftar);

        $periode = PeriodePendaftaranUjian::where('periode_ujian_id', $periodeUjian->id)->firstOrFail();

        $this->assertSame('2027-01-10', $periode->tanggal_dibuka->toDateString());
        $this->assertSame('08:30', substr($periode->jam_dibuka, 0, 5));
        $this->assertSame('2027-01-12', $periode->tanggal_ditutup->toDateString());
        $this->assertSame('16:00', substr($periode->jam_ditutup, 0, 5));
    }

    public function test_admin_dapat_membuat_periode_pendaftaran_untuk_ujian_offline_tanpa_soal(): void
    {
        $this->masukSebagai('admin');

        $ujian = Ujian::create([
            'program_tes_id' => ProgramTes::firstOrFail()->id,
            'judul' => 'Ujian Offline Periode Pendaftaran',
            'mode' => ModeUjian::OFFICIAL->value,
            'pelaksanaan' => PelaksanaanUjian::OFFLINE->value,
            'durasi_menit' => 90,
            'aktif' => true,
        ]);
        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Offline Pendaftaran',
            'tanggal_mulai' => now()->addDays(40)->toDateString(),
            'tanggal_selesai' => now()->addDays(42)->toDateString(),
            'aktif' => true,
        ]);

        $this->post('/admin/pendaftaran-ujian', [
            'periode_ujian_id' => $periodeUjian->id,
            'nama' => 'Pendaftaran Offline',
            'tanggal_dibuka' => now()->subDay()->format('Y-m-d'),
            'jam_dibuka' => '08:30',
            'tanggal_ditutup' => now()->addDays(2)->format('Y-m-d'),
            'jam_ditutup' => '16:00',
            'aktif' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('periode_pendaftaran_ujian', [
            'periode_ujian_id' => $periodeUjian->id,
            'nama' => 'Pendaftaran Offline',
        ]);
    }

    public function test_admin_tidak_dapat_mengubah_tanggal_periode_pendaftaran_jika_sudah_ada_pendaftaran(): void
    {
        $this->masukSebagai('admin');

        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $periode = $slot->periodeUjian->periodePendaftaran;
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::PENDING,
            'lokasi_bukti_pembayaran' => 'payments/periode.png',
        ]);

        $tanggalAwal = $periode->tanggal_dibuka->toDateString();

        $this->put('/admin/pendaftaran-ujian/'.$periode->id, [
            'nama' => $periode->nama,
            'tanggal_dibuka' => now()->addDays(3)->toDateString(),
            'jam_dibuka' => '08:00',
            'tanggal_ditutup' => now()->addDays(5)->toDateString(),
            'jam_ditutup' => '16:00',
            'aktif' => true,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame($tanggalAwal, $periode->fresh()->tanggal_dibuka->toDateString());
    }

    public function test_filter_status_pendaftaran_membedakan_upcoming_dan_closed(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::firstOrFail();

        $buatPeriode = function (array $dataPeriode) use ($programTes): PeriodePendaftaranUjian {
            $ujian = Ujian::create([
                'program_tes_id' => $programTes->id,
                'judul' => 'Ujian '.$dataPeriode['nama'],
                'mode' => ModeUjian::OFFICIAL->value,
                'durasi_menit' => 60,
                'aktif' => true,
            ]);
            $periodeUjian = PeriodeUjian::create([
                'ujian_id' => $ujian->id,
                'judul' => 'Periode '.$dataPeriode['nama'],
                'tanggal_mulai' => now()->addDays(30)->toDateString(),
                'tanggal_selesai' => now()->addDays(32)->toDateString(),
                'aktif' => true,
            ]);

            return PeriodePendaftaranUjian::create([
                ...$dataPeriode,
                'periode_ujian_id' => $periodeUjian->id,
            ]);
        };

        $upcoming = $buatPeriode([
            'nama' => 'Pendaftaran Upcoming',
            'tanggal_dibuka' => now()->addDay()->toDateString(),
            'jam_dibuka' => '08:00',
            'tanggal_ditutup' => now()->addDays(3)->toDateString(),
            'jam_ditutup' => '17:00',
            'aktif' => true,
        ]);
        $closed = $buatPeriode([
            'nama' => 'Pendaftaran Closed',
            'tanggal_dibuka' => now()->subDays(3)->toDateString(),
            'jam_dibuka' => '08:00',
            'tanggal_ditutup' => now()->subDays(2)->toDateString(),
            'jam_ditutup' => '17:00',
            'aktif' => true,
        ]);

        $pageUpcoming = $this->get('/admin/pendaftaran-ujian?f_program_tes_id='.$programTes->id.'&f_status=upcoming')
            ->assertOk()
            ->inertiaPage();
        $idsUpcoming = collect($pageUpcoming['props']['periodePendaftaranUjian']['data'])->pluck('id');
        $this->assertContains($upcoming->id, $idsUpcoming);
        $this->assertNotContains($closed->id, $idsUpcoming);

        $pageClosed = $this->get('/admin/pendaftaran-ujian?f_program_tes_id='.$programTes->id.'&f_status=closed')
            ->assertOk()
            ->inertiaPage();
        $idsClosed = collect($pageClosed['props']['periodePendaftaranUjian']['data'])->pluck('id');
        $this->assertContains($closed->id, $idsClosed);
        $this->assertNotContains($upcoming->id, $idsClosed);
    }

    public function test_halaman_legacy_periode_pendaftaran_tidak_tersedia(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $periodePendaftaran = $slot->periodeUjian->periodePendaftaran;

        $this->get('/admin/pendaftaran-ujian/tambah')->assertNotFound();
        $this->get('/admin/pendaftaran-ujian/'.$periodePendaftaran->id.'/ubah')->assertNotFound();
        $this->get('/admin/pendaftaran-ujian/'.$periodePendaftaran->id)->assertMethodNotAllowed();
    }

    public function test_daftar_periode_pendaftaran_mendukung_q_status_sort_dan_per_page(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $periode = $slot->periodeUjian->periodePendaftaran;
        $programTesId = $slot->periodeUjian->ujian->program_tes_id;

        $page = $this->get('/admin/pendaftaran-ujian?f_program_tes_id='.$programTesId
            .'&q='.urlencode($periode->nama)
            .'&f_status=open&per_page=25&sort=nama&dir=asc')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(25, $page['props']['periodePendaftaranUjian']['per_page']);
        $this->assertTrue(collect($page['props']['periodePendaftaranUjian']['data'])->contains(
            fn (array $item): bool => $item['id'] === $periode->id,
        ));
    }

    public function test_admin_dapat_membuka_ringkasan_peserta_per_program_tes(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $programTesId = $slot->periodeUjian->ujian->program_tes_id;

        PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::PENDING,
        ]);

        $page = $this->get('/admin/pendaftaran-ujian/peserta')
            ->assertOk()
            ->inertiaPage();

        $ringkasan = collect($page['props']['ringkasanProgramTes'])
            ->firstWhere('id', $programTesId);

        $this->assertSame('Admin/PendaftaranUjian/peserta-semua', $page['component']);
        $this->assertNull($page['props']['programTesTerpilihId']);
        $this->assertNotNull($ringkasan);
        $this->assertGreaterThanOrEqual(1, $ringkasan['jumlahUjian']);
    }

    public function test_admin_dapat_membuka_ringkasan_peserta_per_ujian(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $programTesId = $slot->periodeUjian->ujian->program_tes_id;

        PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::PENDING,
        ]);

        $page = $this->get('/admin/pendaftaran-ujian/peserta?program_tes_id='.$programTesId)
            ->assertOk()
            ->inertiaPage();

        $baris = collect($page['props']['ringkasanUjian']['data'])
            ->firstWhere('id', $slot->periodeUjian->ujian_id);

        $this->assertSame('Admin/PendaftaranUjian/peserta-semua', $page['component']);
        $this->assertSame($programTesId, $page['props']['programTesTerpilihId']);
        $this->assertSame($programTesId, $page['props']['programTesTerpilih']['id']);
        $this->assertNotNull($baris);
        $this->assertSame(1, $baris['jumlahPendaftaran']);
        $this->assertSame(1, $baris['pendingCount']);
        $this->assertSame(0, $baris['approvedCount']);
    }

    public function test_ringkasan_peserta_hanya_menampilkan_ujian_yang_memiliki_pendaftaran(): void
    {
        $this->masukSebagai('admin');
        $slotDenganPendaftaran = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $slotTanpaPendaftaran = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDays(2)->setTime(8, 0));
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $programTesId = $slotDenganPendaftaran->periodeUjian->ujian->program_tes_id;

        PendaftaranUjian::create([
            'slot_ujian_id' => $slotDenganPendaftaran->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::PENDING,
        ]);

        $page = $this->get('/admin/pendaftaran-ujian/peserta?program_tes_id='.$programTesId)
            ->assertOk()
            ->inertiaPage();

        $ids = collect($page['props']['ringkasanUjian']['data'])->pluck('id');

        $this->assertTrue($ids->contains($slotDenganPendaftaran->periodeUjian->ujian_id));
        $this->assertFalse($ids->contains($slotTanpaPendaftaran->periodeUjian->ujian_id));
    }

    public function test_ringkasan_peserta_mendukung_filter_approval_program_tes_dan_pencarian(): void
    {
        $this->masukSebagai('admin');
        $slotPending = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $slotApproved = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDays(2)->setTime(8, 0));
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $programTesId = $slotPending->periodeUjian->ujian->program_tes_id;

        PendaftaranUjian::create([
            'slot_ujian_id' => $slotPending->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::PENDING,
        ]);
        PendaftaranUjian::create([
            'slot_ujian_id' => $slotApproved->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $page = $this->get('/admin/pendaftaran-ujian/peserta'
            .'?f_status=pending'
            .'&f_program_tes_id='.$programTesId
            .'&q='.urlencode('Ujian Pendaftaran')
            .'&per_page=25')
            ->assertOk()
            ->inertiaPage();

        $ids = collect($page['props']['ringkasanUjian']['data'])->pluck('id');

        $this->assertTrue($ids->contains($slotPending->periodeUjian->ujian_id));
        $this->assertFalse($ids->contains($slotApproved->periodeUjian->ujian_id));
        $this->assertSame($programTesId, $page['props']['programTesTerpilihId']);
        $this->assertSame('pending', $page['props']['filters']['status']);
        $this->assertSame($programTesId, $page['props']['filters']['program_tes_id']);
        $this->assertSame(25, $page['props']['ringkasanUjian']['per_page']);
    }

    public function test_admin_dapat_membuka_daftar_peserta_per_ujian(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $ujian = $slot->periodeUjian->ujian;
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();

        $pendaftaranPending = PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::PENDING,
        ]);
        $pendaftaranApproved = PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $dosen->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $page = $this->get('/admin/pendaftaran-ujian/peserta?ujian_id='.$ujian->id
            .'&f_status=pending&q='.urlencode($mahasiswa->name).'&per_page=15')
            ->assertOk()
            ->inertiaPage();

        $ids = collect($page['props']['pendaftaranUjian']['data'])->pluck('id');

        $this->assertSame('Admin/PendaftaranUjian/peserta-ujian', $page['component']);
        $this->assertSame($ujian->id, $page['props']['ujianTerpilih']['id']);
        $this->assertSame('pending', $page['props']['filters']['status']);
        $this->assertSame($ujian->id, $page['props']['filters']['ujian_id']);
        $this->assertTrue($ids->contains($pendaftaranPending->id));
        $this->assertFalse($ids->contains($pendaftaranApproved->id));
        $this->assertSame(15, $page['props']['pendaftaranUjian']['per_page']);
    }

    public function test_daftar_peserta_per_ujian_default_menampilkan_status_menunggu(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $ujian = $slot->periodeUjian->ujian;
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();
        $pendaftaranPending = $this->buatPendaftaran($slot, $mahasiswa);
        $pendaftaranApproved = $this->buatPendaftaran($slot, $dosen, StatusPendaftaranUjian::APPROVED);

        $page = $this->get('/admin/pendaftaran-ujian/peserta?ujian_id='.$ujian->id)
            ->assertOk()
            ->inertiaPage();

        $ids = collect($page['props']['pendaftaranUjian']['data'])->pluck('id');

        $this->assertSame('pending', $page['props']['filters']['status']);
        $this->assertTrue($ids->contains($pendaftaranPending->id));
        $this->assertFalse($ids->contains($pendaftaranApproved->id));
    }

    public function test_peserta_tidak_dapat_membuka_daftar_semua_peserta_pendaftaran(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/pendaftaran-ujian/peserta')->assertForbidden();
    }

    public function test_admin_dapat_membuka_halaman_approval_pendaftaran(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $ujian = $slot->periodeUjian->ujian;
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $this->buatPendaftaran($slot, $mahasiswa);

        $page = $this->get('/admin/pendaftaran-ujian/approval')
            ->assertOk()
            ->inertiaPage();

        $baris = collect($page['props']['ringkasanUjian']['data'])->firstWhere('id', $ujian->id);

        $this->assertSame('Admin/PendaftaranUjian/approval', $page['component']);
        $this->assertNotNull($baris);
        $this->assertSame(1, $baris['pendingCount']);
    }

    public function test_halaman_approval_tidak_menampilkan_ujian_tanpa_pendaftaran_pending(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $ujian = $slot->periodeUjian->ujian;
        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();
        $this->buatPendaftaran($slot, $dosen, StatusPendaftaranUjian::APPROVED);

        $page = $this->get('/admin/pendaftaran-ujian/approval')
            ->assertOk()
            ->inertiaPage();

        $ids = collect($page['props']['ringkasanUjian']['data'])->pluck('id');

        $this->assertFalse($ids->contains($ujian->id));
    }

    public function test_admin_melihat_pendaftaran_pending_pada_halaman_approval_per_ujian(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $ujian = $slot->periodeUjian->ujian;
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();
        $pendaftaranPending = $this->buatPendaftaran($slot, $mahasiswa);
        $pendaftaranApproved = $this->buatPendaftaran($slot, $dosen, StatusPendaftaranUjian::APPROVED);

        $page = $this->get('/admin/pendaftaran-ujian/approval?ujian_id='.$ujian->id)
            ->assertOk()
            ->inertiaPage();

        $ids = collect($page['props']['pendaftaranUjian']['data'])->pluck('id');

        $this->assertSame('Admin/PendaftaranUjian/approval-ujian', $page['component']);
        $this->assertSame($ujian->id, $page['props']['ujianTerpilih']['id']);
        $this->assertSame('pending', $page['props']['filters']['status']);
        $this->assertTrue($ids->contains($pendaftaranPending->id));
        $this->assertFalse($ids->contains($pendaftaranApproved->id));
    }

    public function test_peserta_tidak_dapat_membuka_halaman_approval_pendaftaran(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/pendaftaran-ujian/approval')->assertForbidden();
    }

    public function test_admin_melihat_ringkasan_periode_pendaftaran_per_program_tes(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $page = $this->get('/admin/pendaftaran-ujian')
            ->assertOk()
            ->inertiaPage();
        $ringkasan = collect($page['props']['ringkasanProgramTes'])
            ->firstWhere('id', $slot->periodeUjian->ujian->program_tes_id);

        $this->assertNull($page['props']['programTesTerpilihId']);
        $this->assertNotNull($ringkasan);
        $this->assertGreaterThanOrEqual(1, $ringkasan['jumlahUjian']);
        $this->assertGreaterThanOrEqual(1, $ringkasan['jumlahPeriodePendaftaran']);
    }

    public function test_admin_dapat_membuka_daftar_periode_pendaftaran_per_program_tes(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $programTesId = $slot->periodeUjian->ujian->program_tes_id;

        $page = $this->get('/admin/pendaftaran-ujian?program_tes_id='.$programTesId)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame($programTesId, $page['props']['programTesTerpilihId']);
        $this->assertTrue(collect($page['props']['periodePendaftaranUjian']['data'])->every(
            fn (array $periode): bool => $periode['periode_ujian']['ujian']['program_tes_id'] === $programTesId,
        ));
        $this->assertTrue(collect($page['props']['periodeUjian'])->every(
            fn (array $periode): bool => $periode['ujian']['program_tes_id'] === $programTesId,
        ));
    }

    public function test_program_tes_dengan_ujian_aktif_tanpa_periode_pendaftaran_tetap_muncul(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::create([
            'kode' => '010',
            'nama' => 'Program Tes Tanpa Pendaftaran',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);
        Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Aktif Tanpa Pendaftaran',
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        $page = $this->get('/admin/pendaftaran-ujian')
            ->assertOk()
            ->inertiaPage();
        $ringkasan = collect($page['props']['ringkasanProgramTes'])
            ->firstWhere('id', $programTes->id);

        $this->assertNotNull($ringkasan);
        $this->assertSame(1, (int) $ringkasan['jumlahUjian']);
        $this->assertSame(0, (int) $ringkasan['jumlahPeriodePendaftaran']);

        $detail = $this->get('/admin/pendaftaran-ujian?program_tes_id='.$programTes->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame($programTes->id, $detail['props']['programTesTerpilihId']);
        $this->assertEmpty($detail['props']['periodePendaftaranUjian']['data']);
        $this->assertEmpty($detail['props']['periodeUjian']);
    }

    public function test_admin_tidak_dapat_menyimpan_periode_dengan_waktu_tutup_sebelum_dibuka(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $periodePendaftaran = $slot->periodeUjian->periodePendaftaran;
        $tanggal = now()->toDateString();

        $this->put('/admin/pendaftaran-ujian/'.$periodePendaftaran->id, [
            'nama' => 'Periode Tidak Valid',
            'tanggal_dibuka' => $tanggal,
            'jam_dibuka' => '10:00',
            'tanggal_ditutup' => $tanggal,
            'jam_ditutup' => '09:00',
            'aktif' => true,
        ])->assertSessionHasErrors('jam_ditutup');

        $this->assertDatabaseHas('periode_pendaftaran_ujian', [
            'id' => $periodePendaftaran->id,
            'nama' => 'Pendaftaran OFFICIAL',
        ]);
    }

    public function test_superadmin_tidak_dapat_menghapus_periode_yang_sudah_memiliki_sesi(): void
    {
        $this->masukSebagai('superadmin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        SesiUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => Pengguna::where('email', 'peserta@ept.test')->value('id'),
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now(),
            'diserahkan_pada' => now()->addMinutes(30),
        ]);

        $periodePendaftaran = $slot->periodeUjian->periodePendaftaran;

        $this->delete('/admin/pendaftaran-ujian/'.$periodePendaftaran->id)
            ->assertRedirect()
            ->assertSessionHas('error', 'Periode pendaftaran tidak dapat dihapus karena sudah memiliki sesi ujian.');

        $this->assertDatabaseHas('periode_pendaftaran_ujian', ['id' => $periodePendaftaran->id]);
    }

    public function test_mahasiswa_tanpa_approval_identitas_diarahkan_ke_verifikasi_identitas(): void
    {
        $mahasiswa = Pengguna::create([
            'name' => 'Mahasiswa Tanpa Approval',
            'email' => 'unverified-peserta@ept.test',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
            'aktif' => true,
        ]);
        $mahasiswa->assignRole('peserta');

        $this->post('/login', [
            'email' => $mahasiswa->email,
            'password' => 'password',
        ]);

        $this->get('/ujian/jadwal')
            ->assertRedirect(route('onboarding.verify-identity'));
    }

    public function test_mahasiswa_dapat_menelusuri_jadwal_dengan_konteks_ujian(): void
    {
        $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $ujian = $slot->periodeUjian->ujian;

        $rootPage = $this->get('/ujian/jadwal')->assertOk()->inertiaPage();
        $this->assertTrue(collect($rootPage['props']['ringkasanProgramTes'])->contains('id', $ujian->program_tes_id));

        $this->get('/ujian/jadwal?program_tes_id='.$ujian->program_tes_id.'&ujian_id='.$ujian->id)
            ->assertOk();

        $periodPage = $this->get('/ujian/jadwal?program_tes_id='.$ujian->program_tes_id
            .'&ujian_id='.$ujian->id
            .'&periode_ujian_id='.$slot->periode_ujian_id)
            ->assertOk()
            ->inertiaPage();
        $this->assertSame($slot->periode_ujian_id, $periodPage['props']['periodeUjian'][0]['id']);
    }

    public function test_jadwal_menampilkan_jumlah_pendaftaran_yang_disetujui(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $pendaftaran = PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $page = $this->get('/ujian/jadwal?program_tes_id='.$slot->periodeUjian->ujian->program_tes_id
            .'&ujian_id='.$slot->periodeUjian->ujian_id
            .'&periode_ujian_id='.$slot->periode_ujian_id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame($pendaftaran->slot_ujian_id, $page['props']['periodeUjian'][0]['slot_ujian'][0]['id']);
        $this->assertSame(1, $page['props']['periodeUjian'][0]['slot_ujian'][0]['pendaftaran_disetujui_count']);
    }

    public function test_peserta_dapat_membuka_halaman_pendaftaran_ujian(): void
    {
        $this->masukSebagai('peserta');

        $page = $this->get('/ujian/pendaftaran')->assertOk()->inertiaPage();

        $this->assertSame('Ujian/Pendaftaran/index', $page['component']);
        $this->assertArrayHasKey('periodeUjian', $page['props']);
        $this->assertArrayHasKey('pendaftaranSaya', $page['props']);
        $this->assertArrayHasKey('profil', $page['props']);
        $this->assertArrayHasKey('fakultas', $page['props']);
        $this->assertArrayHasKey('programStudi', $page['props']);
        $this->assertArrayHasKey('filters', $page['props']);
    }

    public function test_halaman_pendaftaran_mengurutkan_ujian_pendaftaran_dibuka_dan_jadwal_terdekat(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 10:00:00'));
        $this->masukSebagai('peserta');

        [$periodeDekat] = $this->buatPeriodeUjianUji(
            'Pendaftaran Dekat',
            '2026-12-20',
            '2026-12-31',
            '2026-12-22',
            '2026-12-18',
            '2026-12-30',
        );

        [$periodeJauh] = $this->buatPeriodeUjianUji(
            'Pendaftaran Jauh',
            '2026-12-20',
            '2027-01-10',
            '2027-01-02',
            '2026-12-18',
            '2026-12-30',
        );

        [$periodeTutup] = $this->buatPeriodeUjianUji(
            'Pendaftaran Tutup',
            '2026-12-10',
            '2027-01-10',
            '2027-01-05',
            '2026-12-01',
            '2026-12-10',
        );

        $page = $this->get('/ujian/pendaftaran')->assertOk()->inertiaPage();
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

    public function test_halaman_pendaftaran_membatasi_riwayat_dengan_paginasi(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');

        for ($index = 1; $index <= 16; $index++) {
            $slot = $this->buatSlot(
                ModeUjian::OFFICIAL->value,
                now()->addDays($index)->setTime(8, 0),
            );

            $this->buatPendaftaran($slot, $mahasiswa, StatusPendaftaranUjian::APPROVED);
        }

        $halamanPertama = $this->get('/ujian/pendaftaran')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(16, $halamanPertama['props']['pendaftaranSaya']['total']);
        $this->assertCount(15, $halamanPertama['props']['pendaftaranSaya']['data']);

        $halamanKedua = $this->get('/ujian/pendaftaran?page=2')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(2, $halamanKedua['props']['pendaftaranSaya']['current_page']);
        $this->assertCount(1, $halamanKedua['props']['pendaftaranSaya']['data']);
    }

    public function test_halaman_pendaftaran_membawa_filter_slot_dari_link_ujian_resmi(): void
    {
        $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $page = $this->get('/ujian/pendaftaran?slot_ujian_id='.$slot->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame($slot->id, $page['props']['filters']['slot_ujian_id']);
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_halaman_pendaftaran_ujian(): void
    {
        $this->get('/ujian/pendaftaran')->assertRedirect('/login');
    }

    public function test_admin_tidak_dapat_membuka_halaman_pendaftaran_ujian(): void
    {
        $this->masukSebagai('admin');

        $this->get('/ujian/pendaftaran')->assertForbidden();
    }

    public function test_halaman_pendaftaran_menampilkan_slot_tersedia_dan_status_pendaftaran_peserta(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slotDisetujui = SlotUjian::whereDate('tanggal', '>=', now()->toDateString())->firstOrFail();

        PendaftaranUjian::create([
            'slot_ujian_id' => $slotDisetujui->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $page = $this->get('/ujian/pendaftaran')->assertOk()->inertiaPage();
        $slots = collect($page['props']['periodeUjian'])
            ->flatMap(fn (array $periode): array => $periode['slot_ujian'] ?? []);

        $this->assertTrue($slots->contains(fn (array $slot): bool => $slot['pendaftaran_terbuka'] === true
            && $slot['pendaftaran_status'] === null));
        $this->assertTrue($slots->contains(fn (array $slot): bool => $slot['pendaftaran_status'] === 'approved'));

        $riwayat = collect($page['props']['pendaftaranSaya']['data']);
        $this->assertTrue($riwayat->contains(fn (array $pendaftaran): bool => $pendaftaran['status'] === 'approved'));
    }

    public function test_halaman_pendaftaran_menampilkan_riwayat_di_luar_periode_aktif(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subDays(2)->setTime(8, 0));
        $slot->periodeUjian->update([
            'tanggal_selesai' => now()->subDay()->toDateString(),
        ]);

        $pendaftaran = PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $page = $this->get('/ujian/pendaftaran')->assertOk()->inertiaPage();
        $riwayat = collect($page['props']['pendaftaranSaya']['data']);

        $this->assertTrue(
            $riwayat->contains(fn (array $item): bool => $item['id'] === $pendaftaran->id),
        );
        $this->assertFalse(
            collect($page['props']['periodeUjian'])->pluck('id')->contains($slot->periode_ujian_id),
        );
    }

    public function test_mahasiswa_mengajukan_pendaftaran_official_dengan_bukti_pembayaran(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $buktiPembayaran = UploadedFile::fake()->image('bukti.png')->size(3000);
        $ukuranBuktiPembayaran = $buktiPembayaran->getSize();

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'nomor_identitas' => '2200099999',
            'fakultas_id' => $mahasiswa->profilPeserta->fakultas_id,
            'program_studi_id' => $mahasiswa->profilPeserta->program_studi_id,
            'tahun_mulai' => 2022,
            'bukti_pembayaran' => $buktiPembayaran,
        ])->assertRedirect();

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::PENDING->value,
        ]);
        $this->assertDatabaseHas('profil_peserta', [
            'pengguna_id' => $mahasiswa->id,
            'nomor_identitas' => $mahasiswa->profilPeserta->nomor_identitas,
        ]);

        $pendaftaran = PendaftaranUjian::where('slot_ujian_id', $slot->id)->firstOrFail();

        $this->assertNotNull($pendaftaran->lokasi_bukti_pembayaran);
        $this->assertStringEndsWith('.webp', $pendaftaran->lokasi_bukti_pembayaran);
        $this->assertTrue(Storage::disk('local')->exists($pendaftaran->lokasi_bukti_pembayaran));
        $this->assertSame(
            $ukuranBuktiPembayaran,
            $pendaftaran->ukuran_bukti_pembayaran,
        );
        $this->assertLessThanOrEqual(
            2 * 1024 * 1024,
            Storage::disk('local')->size($pendaftaran->lokasi_bukti_pembayaran),
        );
    }

    public function test_pendaftaran_official_menolak_bukti_pembayaran_yang_tidak_diunggah(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'nomor_identitas' => $mahasiswa->profilPeserta->nomor_identitas,
            'fakultas_id' => $mahasiswa->profilPeserta->fakultas_id,
            'program_studi_id' => $mahasiswa->profilPeserta->program_studi_id,
            'tahun_mulai' => $mahasiswa->profilPeserta->tahun_mulai,
        ])->assertSessionHasErrors('bukti_pembayaran');

        $this->assertDatabaseMissing('pendaftaran_ujian', ['slot_ujian_id' => $slot->id]);
    }

    public function test_pendaftaran_official_menolak_bukti_pembayaran_lebih_dari_lima_mb(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'nomor_identitas' => $mahasiswa->profilPeserta->nomor_identitas,
            'fakultas_id' => $mahasiswa->profilPeserta->fakultas_id,
            'program_studi_id' => $mahasiswa->profilPeserta->program_studi_id,
            'tahun_mulai' => $mahasiswa->profilPeserta->tahun_mulai,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png')->size(6 * 1024),
        ])->assertSessionHasErrors('bukti_pembayaran');

        $this->assertDatabaseMissing('pendaftaran_ujian', ['slot_ujian_id' => $slot->id]);
    }

    public function test_pendaftaran_official_menolak_bukti_pembayaran_dengan_dimensi_terlalu_besar(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $response = $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'nomor_identitas' => $mahasiswa->profilPeserta->nomor_identitas,
            'fakultas_id' => $mahasiswa->profilPeserta->fakultas_id,
            'program_studi_id' => $mahasiswa->profilPeserta->program_studi_id,
            'tahun_mulai' => $mahasiswa->profilPeserta->tahun_mulai,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png', 6001, 100),
        ]);

        $response->assertSessionHasErrors('bukti_pembayaran');
        $this->assertSame(
            BatasUnggahan::pesanDimensi(),
            session('errors')->first('bukti_pembayaran'),
        );
        $this->assertDatabaseMissing('pendaftaran_ujian', ['slot_ujian_id' => $slot->id]);
    }

    public function test_pendaftaran_official_ditolak_setelah_periode_pendaftaran_ditutup(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $slot->periodeUjian->periodePendaftaran->update([
            'tanggal_ditutup' => now()->subMinute()->toDateString(),
            'jam_ditutup' => now()->subMinute()->format('H:i:s'),
        ]);

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'nomor_identitas' => $mahasiswa->profilPeserta->nomor_identitas,
            'fakultas_id' => $mahasiswa->profilPeserta->fakultas_id,
            'program_studi_id' => $mahasiswa->profilPeserta->program_studi_id,
            'tahun_mulai' => $mahasiswa->profilPeserta->tahun_mulai,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect()->assertSessionHas('error', 'Pendaftaran ujian sudah ditutup.');

        $this->assertDatabaseMissing('pendaftaran_ujian', ['slot_ujian_id' => $slot->id]);
    }

    public function test_pendaftaran_official_ditolak_jika_slot_sudah_lewat(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subDay()->setTime(8, 0));

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'nomor_identitas' => $mahasiswa->profilPeserta->nomor_identitas,
            'fakultas_id' => $mahasiswa->profilPeserta->fakultas_id,
            'program_studi_id' => $mahasiswa->profilPeserta->program_studi_id,
            'tahun_mulai' => $mahasiswa->profilPeserta->tahun_mulai,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect()->assertSessionHas('error', 'Pendaftaran tidak dapat diajukan setelah slot ujian dimulai.');

        $this->assertDatabaseMissing('pendaftaran_ujian', ['slot_ujian_id' => $slot->id]);
    }

    public function test_admin_tidak_dapat_membatalkan_pendaftaran_setelah_slot_dimulai(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subDay()->setTime(8, 0));
        $pendaftaran = PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::APPROVED,
            'lokasi_bukti_pembayaran' => 'payments/lampau.png',
        ]);

        $this->post('/logout');
        $this->masukSebagai('admin');

        $this->patch('/admin/pendaftaran-ujian/'.$pendaftaran->id.'/batalkan')
            ->assertRedirect()
            ->assertSessionHas('error', 'Pendaftaran tidak dapat dibatalkan setelah slot ujian dimulai.');

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaran->id,
            'status' => StatusPendaftaranUjian::APPROVED->value,
        ]);
    }

    public function test_admin_dapat_menyetujui_pendaftaran_dan_mahasiswa_dapat_membatalkannya(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'nomor_identitas' => $mahasiswa->profilPeserta->nomor_identitas,
            'fakultas_id' => $mahasiswa->profilPeserta->fakultas_id,
            'program_studi_id' => $mahasiswa->profilPeserta->program_studi_id,
            'tahun_mulai' => $mahasiswa->profilPeserta->tahun_mulai,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();

        $pendaftaran = PendaftaranUjian::where('slot_ujian_id', $slot->id)
            ->where('pengguna_id', $mahasiswa->id)
            ->firstOrFail();
        $this->post('/logout');
        $this->masukSebagai('admin');

        $this->patch('/admin/pendaftaran-ujian/'.$pendaftaran->id.'/setujui')
            ->assertRedirect();
        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaran->id,
            'status' => StatusPendaftaranUjian::APPROVED->value,
            'catatan_admin' => null,
        ]);

        $this->post('/logout');
        $this->masukSebagai('peserta');
        $this->delete('/ujian/pendaftaran/'.$pendaftaran->id)->assertRedirect();

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaran->id,
            'status' => StatusPendaftaranUjian::CANCELLED->value,
        ]);

        $page = $this->get('/ujian/pendaftaran')->assertOk()->inertiaPage();
        $riwayat = collect($page['props']['pendaftaranSaya']['data']);

        $this->assertTrue(
            $riwayat->contains(fn (array $item): bool => $item['id'] === $pendaftaran->id),
        );
    }

    public function test_admin_dapat_menolak_pendaftaran_dengan_catatan(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $pendaftaran = $this->buatPendaftaran($slot, $mahasiswa);

        $this->patch('/admin/pendaftaran-ujian/'.$pendaftaran->id.'/tolak', [
            'catatan_admin' => '<p><strong>Bukti</strong> tidak valid.</p><script>alert(1)</script>',
        ])->assertRedirect();

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaran->id,
            'status' => StatusPendaftaranUjian::REJECTED->value,
            'catatan_admin' => '<p><strong>Bukti</strong> tidak valid.</p>',
        ]);
    }

    public function test_superadmin_dapat_menyetujui_semua_pendaftaran_pada_ujian(): void
    {
        $this->masukSebagai('superadmin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();
        $pendaftaranMahasiswa = $this->buatPendaftaran($slot, $mahasiswa);
        $pendaftaranDosen = $this->buatPendaftaran($slot, $dosen);

        $this->patch('/admin/pendaftaran-ujian/bulk/setujui-semua', [
            'ujian_id' => $slot->periodeUjian->ujian_id,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaranMahasiswa->id,
            'status' => StatusPendaftaranUjian::APPROVED->value,
            'catatan_admin' => null,
        ]);
        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaranDosen->id,
            'status' => StatusPendaftaranUjian::APPROVED->value,
            'catatan_admin' => null,
        ]);
    }

    public function test_setujui_semua_pending_rollback_jika_salah_satu_tanpa_bukti_pembayaran(): void
    {
        $this->masukSebagai('superadmin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();
        $pendaftaranLengkap = $this->buatPendaftaran($slot, $mahasiswa);
        $pendaftaranTanpaBukti = $this->buatPendaftaran($slot, $dosen, buktiPembayaran: null);

        $this->patch('/admin/pendaftaran-ujian/bulk/setujui-semua', [
            'ujian_id' => $slot->periodeUjian->ujian_id,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaranLengkap->id,
            'status' => StatusPendaftaranUjian::PENDING->value,
        ]);
        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaranTanpaBukti->id,
            'status' => StatusPendaftaranUjian::PENDING->value,
        ]);
    }

    public function test_setujui_semua_pending_hanya_untuk_ujian_terkait(): void
    {
        $this->masukSebagai('superadmin');
        $slotPertama = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $slotKedua = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDays(2)->setTime(8, 0));
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();
        $pendaftaranPertama = $this->buatPendaftaran($slotPertama, $mahasiswa);
        $pendaftaranKedua = $this->buatPendaftaran($slotKedua, $dosen);

        $this->patch('/admin/pendaftaran-ujian/bulk/setujui-semua', [
            'ujian_id' => $slotPertama->periodeUjian->ujian_id,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaranPertama->id,
            'status' => StatusPendaftaranUjian::APPROVED->value,
        ]);
        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaranKedua->id,
            'status' => StatusPendaftaranUjian::PENDING->value,
        ]);
    }

    public function test_tolak_semua_pending_hanya_untuk_ujian_terkait(): void
    {
        $this->masukSebagai('superadmin');
        $slotPertama = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $slotKedua = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDays(2)->setTime(8, 0));
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();
        $pendaftaranPertama = $this->buatPendaftaran($slotPertama, $mahasiswa);
        $pendaftaranKedua = $this->buatPendaftaran($slotKedua, $dosen);

        $this->patch('/admin/pendaftaran-ujian/bulk/tolak-semua', [
            'ujian_id' => $slotPertama->periodeUjian->ujian_id,
            'catatan_admin' => 'Ditolak massal oleh admin.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaranPertama->id,
            'status' => StatusPendaftaranUjian::REJECTED->value,
        ]);
        $this->assertStringContainsString(
            'Ditolak massal oleh admin.',
            (string) PendaftaranUjian::findOrFail($pendaftaranPertama->id)->catatan_admin,
        );
        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaranKedua->id,
            'status' => StatusPendaftaranUjian::PENDING->value,
        ]);
    }

    public function test_tolak_semua_pending_mewajibkan_catatan_admin(): void
    {
        $this->masukSebagai('superadmin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $pendaftaran = $this->buatPendaftaran($slot, $mahasiswa);

        $this->patch('/admin/pendaftaran-ujian/bulk/tolak-semua', [
            'ujian_id' => $slot->periodeUjian->ujian_id,
        ])->assertSessionHasErrors('catatan_admin');

        $this->patch('/admin/pendaftaran-ujian/bulk/tolak-semua', [
            'ujian_id' => $slot->periodeUjian->ujian_id,
            'catatan_admin' => '<p><br></p>',
        ])->assertSessionHasErrors('catatan_admin');

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaran->id,
            'status' => StatusPendaftaranUjian::PENDING->value,
        ]);
    }

    public function test_tolak_semua_pending_gagal_jika_tidak_ada_pending(): void
    {
        $this->masukSebagai('superadmin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $this->patch('/admin/pendaftaran-ujian/bulk/tolak-semua', [
            'ujian_id' => $slot->periodeUjian->ujian_id,
            'catatan_admin' => 'Tidak ada peserta pending.',
        ])->assertRedirect()->assertSessionHas('error');
    }

    public function test_peserta_tidak_dapat_menolak_semua_pending(): void
    {
        $this->masukSebagai('peserta');

        $this->patch('/admin/pendaftaran-ujian/bulk/tolak-semua', [
            'ujian_id' => SlotUjian::firstOrFail()->periodeUjian->ujian_id,
            'catatan_admin' => 'Percobaan peserta.',
        ])->assertForbidden();
    }

    public function test_mahasiswa_dapat_mengajukan_ulang_setelah_membatalkan_pendaftaran(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'nomor_identitas' => $mahasiswa->profilPeserta->nomor_identitas,
            'fakultas_id' => $mahasiswa->profilPeserta->fakultas_id,
            'program_studi_id' => $mahasiswa->profilPeserta->program_studi_id,
            'tahun_mulai' => $mahasiswa->profilPeserta->tahun_mulai,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();

        $pendaftaran = PendaftaranUjian::where('slot_ujian_id', $slot->id)
            ->where('pengguna_id', $mahasiswa->id)
            ->firstOrFail();

        $this->delete('/ujian/pendaftaran/'.$pendaftaran->id)->assertRedirect();
        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaran->id,
            'status' => StatusPendaftaranUjian::CANCELLED->value,
        ]);

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'nomor_identitas' => $mahasiswa->profilPeserta->nomor_identitas,
            'fakultas_id' => $mahasiswa->profilPeserta->fakultas_id,
            'program_studi_id' => $mahasiswa->profilPeserta->program_studi_id,
            'tahun_mulai' => $mahasiswa->profilPeserta->tahun_mulai,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti-ulang.png'),
        ])->assertRedirect();

        $pendaftaranUlang = PendaftaranUjian::where('slot_ujian_id', $slot->id)
            ->where('pengguna_id', $mahasiswa->id)
            ->firstOrFail();

        $this->assertSame($pendaftaran->id, $pendaftaranUlang->id);
        $this->assertSame(StatusPendaftaranUjian::PENDING, $pendaftaranUlang->status);
        $this->assertSame(1, PendaftaranUjian::where('slot_ujian_id', $slot->id)
            ->where('pengguna_id', $mahasiswa->id)
            ->count());

        $page = $this->get('/ujian/pendaftaran')->assertOk()->inertiaPage();
        $riwayat = collect($page['props']['pendaftaranSaya']['data']);

        $this->assertTrue(
            $riwayat->contains(fn (array $item): bool => $item['id'] === $pendaftaranUlang->id),
        );
    }

    public function test_pendaftaran_menolak_slot_lain_pada_ujian_yang_sama(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slotPertama = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $slotKedua = SlotUjian::create([
            'periode_ujian_id' => $slotPertama->periode_ujian_id,
            'tanggal' => $slotPertama->tanggal->toDateString(),
            'waktu_mulai' => '13:00:00',
            'waktu_selesai' => '15:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        $this->buatPendaftaran($slotPertama, $mahasiswa, StatusPendaftaranUjian::PENDING);

        $this->post('/ujian/slot/'.$slotKedua->id.'/pendaftaran', [
            'nomor_identitas' => $mahasiswa->profilPeserta->nomor_identitas,
            'fakultas_id' => $mahasiswa->profilPeserta->fakultas_id,
            'program_studi_id' => $mahasiswa->profilPeserta->program_studi_id,
            'tahun_mulai' => 2022,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect()
            ->assertSessionHas('error', 'Anda masih memiliki pendaftaran aktif pada ujian ini.');

        $this->assertDatabaseMissing('pendaftaran_ujian', [
            'slot_ujian_id' => $slotKedua->id,
            'pengguna_id' => $mahasiswa->id,
        ]);
    }

    public function test_pendaftaran_pending_dapat_dibatalkan_setelah_slot_mulai(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subDay()->setTime(8, 0));
        $pendaftaran = $this->buatPendaftaran($slot, $mahasiswa);

        $this->delete('/ujian/pendaftaran/'.$pendaftaran->id)
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaran->id,
            'status' => StatusPendaftaranUjian::CANCELLED->value,
        ]);
    }

    public function test_pendaftaran_tidak_mengubah_identitas_dari_request(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $identitasAwal = $mahasiswa->profilPeserta->nomor_identitas;
        $prodiAwal = $mahasiswa->profilPeserta->program_studi_id;

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'nomor_identitas' => '9999999999',
            'program_studi_id' => '00000000-0000-0000-0000-000000000000',
            'tahun_mulai' => 2000,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();

        $this->assertDatabaseHas('profil_peserta', [
            'pengguna_id' => $mahasiswa->id,
            'nomor_identitas' => $identitasAwal,
            'program_studi_id' => $prodiAwal,
        ]);
        $this->assertDatabaseHas('pendaftaran_ujian', [
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::PENDING->value,
        ]);
    }

    public function test_mulai_ujian_menolak_swafoto_bukan_gambar(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subMinutes(5));
        $this->buatPendaftaran($slot, $mahasiswa, StatusPendaftaranUjian::APPROVED);

        $this->post('/ujian/slot/'.$slot->id.'/mulai', [
            'jenis_perangkat' => 'desktop',
            'agen_pengguna_perangkat' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'swafoto' => UploadedFile::fake()->create('selfie.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('swafoto');

        $this->assertSame(0, SesiUjian::where('slot_ujian_id', $slot->id)->count());
    }

    public function test_mulai_ujian_menolak_swafoto_lebih_dari_6000_piksel(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subMinutes(5));
        $this->buatPendaftaran($slot, $mahasiswa, StatusPendaftaranUjian::APPROVED);

        $this->post('/ujian/slot/'.$slot->id.'/mulai', [
            'jenis_perangkat' => 'desktop',
            'agen_pengguna_perangkat' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'swafoto' => UploadedFile::fake()->image('selfie.png', 6001, 100),
        ])->assertSessionHasErrors('swafoto');

        $this->assertSame(0, SesiUjian::where('slot_ujian_id', $slot->id)->count());
    }

    public function test_mulai_ujian_melanjutkan_sesi_aktif_pada_slot_yang_sama(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subMinutes(5));
        $this->buatPendaftaran($slot, $mahasiswa, StatusPendaftaranUjian::APPROVED);
        $sesi = SesiUjian::create([
            'slot_ujian_id' => $slot->id,
            'ujian_id' => $slot->periodeUjian->ujian_id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusSesi::IN_PROGRESS,
            'dimulai_pada' => now(),
        ]);

        $this->post('/ujian/slot/'.$slot->id.'/mulai', [
            'jenis_perangkat' => 'desktop',
            'agen_pengguna_perangkat' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'swafoto' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertRedirect(route('ujian.kerjakan', $sesi->id));

        $this->assertSame(1, SesiUjian::where('slot_ujian_id', $slot->id)->count());
    }

    public function test_mulai_ujian_menolak_sesi_aktif_dari_ujian_lain(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slotTarget = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subMinutes(5));
        $this->buatPendaftaran($slotTarget, $mahasiswa, StatusPendaftaranUjian::APPROVED);
        $slotLain = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        SesiUjian::create([
            'slot_ujian_id' => $slotLain->id,
            'ujian_id' => $slotLain->periodeUjian->ujian_id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusSesi::IN_PROGRESS,
            'dimulai_pada' => now(),
        ]);

        $this->post('/ujian/slot/'.$slotTarget->id.'/mulai', [
            'jenis_perangkat' => 'desktop',
            'agen_pengguna_perangkat' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'swafoto' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertRedirect()
            ->assertSessionHas('error', 'Selesaikan sesi ujian yang sedang berjalan terlebih dahulu.');

        $this->assertDatabaseMissing('sesi_ujian', [
            'slot_ujian_id' => $slotTarget->id,
            'pengguna_id' => $mahasiswa->id,
        ]);
    }

    public function test_riwayat_pendaftaran_menampilkan_status_dibatalkan(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slotTampil = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $slotBatal = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDays(2)->setTime(8, 0));

        $pendaftaranTampil = PendaftaranUjian::create([
            'slot_ujian_id' => $slotTampil->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);
        $pendaftaranBatal = PendaftaranUjian::create([
            'slot_ujian_id' => $slotBatal->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::CANCELLED,
        ]);

        $page = $this->get('/ujian/pendaftaran')->assertOk()->inertiaPage();
        $riwayat = collect($page['props']['pendaftaranSaya']['data']);

        $this->assertTrue(
            $riwayat->contains(fn (array $item): bool => $item['id'] === $pendaftaranTampil->id),
        );
        $this->assertTrue(
            $riwayat->contains(fn (array $item): bool => $item['id'] === $pendaftaranBatal->id),
        );
    }

    public function test_official_yang_menunggu_tidak_dapat_masuk_ke_pemeriksaan_awal(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'nomor_identitas' => $mahasiswa->profilPeserta->nomor_identitas,
            'fakultas_id' => $mahasiswa->profilPeserta->fakultas_id,
            'program_studi_id' => $mahasiswa->profilPeserta->program_studi_id,
            'tahun_mulai' => $mahasiswa->profilPeserta->tahun_mulai,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();

        $this->get('/ujian/slot/'.$slot->id.'/pemeriksaan-awal')
            ->assertRedirect(route('ujian.jadwal'))
            ->assertSessionHas('error', 'Pendaftaran ujian Anda belum disetujui.');
    }

    public function test_dosen_dapat_mengajukan_pendaftaran_official(): void
    {
        $dosen = $this->masukSebagai('dosen');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'nomor_identitas' => 'NIDN-2200010002',
            'fakultas_id' => $dosen->profilPeserta->fakultas_id,
            'program_studi_id' => $dosen->profilPeserta->program_studi_id,
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $dosen->id,
            'status' => StatusPendaftaranUjian::PENDING->value,
        ]);
    }

    public function test_pendaftaran_mengarahkan_ke_verifikasi_jika_profil_belum_lengkap(): void
    {
        $dosen = $this->masukSebagai('dosen');
        $dosen->profilPeserta->update([
            'fakultas_id' => null,
            'program_studi_id' => null,
        ]);
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect(route('onboarding.verify-identity'));

        $this->assertDatabaseMissing('pendaftaran_ujian', ['slot_ujian_id' => $slot->id]);
    }

    public function test_tryout_tidak_membuat_pendaftaran_saat_sesi_dimulai(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $ujian = $this->buatUjianTryout();
        $this->lengkapiSoalUjian($ujian);
        $jumlahPendaftaranAwal = PendaftaranUjian::where('pengguna_id', $mahasiswa->id)->count();

        $this->post('/ujian/tryout/'.$ujian->id.'/mulai')->assertRedirect();

        $this->assertSame(
            $jumlahPendaftaranAwal,
            PendaftaranUjian::where('pengguna_id', $mahasiswa->id)->count(),
        );
        $this->assertDatabaseHas('sesi_ujian', [
            'ujian_id' => $ujian->id,
            'slot_ujian_id' => null,
            'pengguna_id' => $mahasiswa->id,
        ]);

        $sesi = SesiUjian::where('ujian_id', $ujian->id)
            ->where('pengguna_id', $mahasiswa->id)
            ->firstOrFail();

        $this->assertNotNull($sesi->skema_penilaian_id);
        $this->assertNotNull($sesi->snapshot_penilaian);
        $this->assertSame('400.0', $sesi->skor_total_maksimum);
    }

    public function test_sesi_memakai_snapshot_walau_skema_diubah(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $ujian = $this->buatUjianTryout();
        $this->lengkapiSoalUjian($ujian);

        $this->post('/ujian/tryout/'.$ujian->id.'/mulai')->assertRedirect();

        $sesi = SesiUjian::where('ujian_id', $ujian->id)
            ->where('pengguna_id', $mahasiswa->id)
            ->firstOrFail();

        $snapshotAwal = $sesi->snapshot_penilaian;
        $skemaAwalId = $sesi->skema_penilaian_id;

        $layanan = app(LayananAturanPenilaian::class);
        $programTes = ProgramTes::findOrFail($ujian->program_tes_id);
        $skema = $layanan->temukanSkema($skemaAwalId);
        $reading = Section::where('program_tes_id', $programTes->id)
            ->where('nama', 'Reading')
            ->firstOrFail();

        $ujianAktifIds = Ujian::where('program_tes_id', $programTes->id)
            ->where('aktif', true)
            ->pluck('id')
            ->all();

        Ujian::whereIn('id', $ujianAktifIds)->update(['aktif' => false]);

        $layanan->simpanAturan($skema, $reading, [
            'tabel_konversi' => array_fill(0, 51, 200),
            'skor_mentah_maksimum' => 50,
            'skor_skala_minimum' => 100,
            'skor_skala_maksimum' => 200,
        ]);

        Ujian::whereIn('id', $ujianAktifIds)->update(['aktif' => true]);

        $partUjian = PartUjian::where('ujian_id', $ujian->id)
            ->orderBy('urutan')
            ->get();

        foreach ($partUjian as $index => $part) {
            $soalIds = $part->soalPartUjian()->pluck('soal_id');

            foreach ($soalIds as $soalId) {
                $this->postJson("/ujian/sesi/{$sesi->id}/jawaban", [
                    'soal_id' => $soalId,
                    'teks_jawaban' => 'A',
                ])->assertOk();
            }

            if ($index < $partUjian->count() - 1) {
                $this->postJson("/ujian/sesi/{$sesi->id}/selesaikan-section", [
                    'part_ujian_id' => $part->id,
                ])->assertOk();
            }
        }

        $this->post("/ujian/sesi/{$sesi->id}/serahkan")->assertRedirect(route('ujian.hasil', $sesi->id));

        $sesi->refresh();

        $this->assertSame($skemaAwalId, $sesi->skema_penilaian_id);
        $this->assertSame($snapshotAwal, $sesi->snapshot_penilaian);
        $this->assertSame('204.0', $sesi->skor_total);
        $this->assertFalse($sesi->lulus);
    }

    private function buatSlotDalamPeriode(SlotUjian $slotAcuan, Carbon $tanggal): SlotUjian
    {
        return SlotUjian::create([
            'periode_ujian_id' => $slotAcuan->periode_ujian_id,
            'tanggal' => $tanggal->toDateString(),
            'waktu_mulai' => $tanggal->format('H:i:s'),
            'waktu_selesai' => $tanggal->copy()->addHours(2)->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
    }

    private function buatSesiUntukSlot(
        SlotUjian $slot,
        Pengguna $pengguna,
        StatusSesi $status = StatusSesi::SUBMITTED,
    ): SesiUjian {
        return SesiUjian::create([
            'slot_ujian_id' => $slot->id,
            'ujian_id' => $slot->periodeUjian->ujian_id,
            'pengguna_id' => $pengguna->id,
            'status' => $status,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => now(),
        ]);
    }

    private function buatSlotUntukUjian(Ujian $ujian, Carbon $tanggal, int $kapasitas = 30): SlotUjian
    {
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Uji '.$tanggal->format('YmdHis').' '.uniqid(),
            'tanggal_mulai' => $tanggal->copy()->subDay()->toDateString(),
            'tanggal_selesai' => $tanggal->copy()->addDay()->toDateString(),
            'aktif' => true,
        ]);

        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periode->id,
            'nama' => 'Pendaftaran '.$periode->judul,
            'tanggal_dibuka' => now()->subDay()->toDateString(),
            'jam_dibuka' => now()->subDay()->format('H:i:s'),
            'tanggal_ditutup' => now()->addDays(2)->toDateString(),
            'jam_ditutup' => now()->addDays(2)->format('H:i:s'),
            'aktif' => true,
        ]);

        return SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => $tanggal->toDateString(),
            'waktu_mulai' => $tanggal->format('H:i:s'),
            'waktu_selesai' => $tanggal->copy()->addHours(2)->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => $kapasitas,
            'aktif' => true,
        ]);
    }

    public function test_pengajuan_ditolak_saat_kuota_slot_penuh(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0), 1);
        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();

        $this->buatPendaftaran($slot, $dosen, StatusPendaftaranUjian::PENDING);

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect()->assertSessionHas('error', 'Kuota slot ujian sudah penuh.');

        $this->assertDatabaseMissing('pendaftaran_ujian', [
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $mahasiswa->id,
        ]);
    }

    public function test_persetujuan_ditolak_jika_kapasitas_slot_sudah_penuh(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0), 1);
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();

        $pendaftaran = $this->buatPendaftaran($slot, $peserta);
        $this->buatPendaftaran($slot, $dosen);

        $this->patch('/admin/pendaftaran-ujian/'.$pendaftaran->id.'/setujui')
            ->assertRedirect()
            ->assertSessionHas('error', 'Kuota slot ujian sudah penuh.');

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaran->id,
            'status' => StatusPendaftaranUjian::PENDING->value,
        ]);
    }

    public function test_pengajuan_ditolak_jika_jadwal_bentrok_dengan_ujian_lain(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slotPertama = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $slotKedua = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $this->buatPendaftaran($slotPertama, $mahasiswa, StatusPendaftaranUjian::PENDING);

        $response = $this->post('/ujian/slot/'.$slotKedua->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();

        $this->assertStringContainsString(
            'Jadwal bentrok',
            (string) session('error'),
        );

        $this->assertDatabaseMissing('pendaftaran_ujian', [
            'slot_ujian_id' => $slotKedua->id,
            'pengguna_id' => $mahasiswa->id,
        ]);
    }

    public function test_no_show_menjadi_expired_dan_memblokir_ujian_yang_sama(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subDay()->setTime(8, 0));
        $pendaftaran = $this->buatPendaftaran($slot, $mahasiswa, StatusPendaftaranUjian::APPROVED);

        app(TandaiPendaftaranKedaluwarsaAction::class)->execute();

        $this->assertSame(StatusPendaftaranUjian::EXPIRED, $pendaftaran->fresh()->status);

        $slotBaru = $this->buatSlotUntukUjian(
            $slot->periodeUjian->ujian,
            now()->addDays(5)->setTime(8, 0),
        );

        $this->post('/ujian/slot/'.$slotBaru->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertStringContainsString(
            'tidak hadir',
            (string) session('error'),
        );
    }

    public function test_pending_yang_lewat_slot_dibatalkan_dan_tidak_memblokir_ujian_yang_sama(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subDay()->setTime(8, 0));
        $pendaftaran = $this->buatPendaftaran($slot, $mahasiswa, StatusPendaftaranUjian::PENDING);

        app(TandaiPendaftaranKedaluwarsaAction::class)->execute();

        $this->assertSame(StatusPendaftaranUjian::CANCELLED, $pendaftaran->fresh()->status);

        $slotBaru = $this->buatSlotUntukUjian(
            $slot->periodeUjian->ujian,
            now()->addDays(5)->setTime(8, 0),
        );

        $this->post('/ujian/slot/'.$slotBaru->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'slot_ujian_id' => $slotBaru->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::PENDING->value,
        ]);
    }

    public function test_superadmin_dapat_membuka_status_hangus(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subDay()->setTime(8, 0));
        $pendaftaran = $this->buatPendaftaran($slot, $mahasiswa, StatusPendaftaranUjian::APPROVED);

        app(TandaiPendaftaranKedaluwarsaAction::class)->execute();
        $this->assertSame(StatusPendaftaranUjian::EXPIRED, $pendaftaran->fresh()->status);

        $this->post('/logout');
        $this->masukSebagai('superadmin');

        $this->patch('/admin/pendaftaran-ujian/'.$pendaftaran->id.'/buka-hangus', [
            'catatan_admin' => 'Peserta sakit, dibuka oleh admin.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'id' => $pendaftaran->id,
            'status' => StatusPendaftaranUjian::CANCELLED->value,
        ]);
    }

    public function test_identitas_terkunci_setelah_pendaftaran_disetujui(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();

        $pendaftaran = PendaftaranUjian::where('slot_ujian_id', $slot->id)
            ->where('pengguna_id', $mahasiswa->id)
            ->firstOrFail();

        $this->post('/logout');
        $this->masukSebagai('admin');
        $this->patch('/admin/pendaftaran-ujian/'.$pendaftaran->id.'/setujui')->assertRedirect();

        $mahasiswa->refresh()->load('profilPeserta');
        $identitasAwal = $mahasiswa->profilPeserta->nomor_identitas;

        $this->assertNotNull($mahasiswa->profilPeserta->identitas_terkunci_pada);

        $this->post('/logout');
        $this->masukSebagai('peserta');

        $this->post('/onboarding/upload-identity', [
            'jenis_kelamin' => 'laki-laki',
            'nomor_identitas' => '9999999998',
            'fakultas_id' => $mahasiswa->profilPeserta->fakultas_id,
            'program_studi_id' => $mahasiswa->profilPeserta->program_studi_id,
            'tahun_mulai' => $mahasiswa->profilPeserta->tahun_mulai,
        ])->assertSessionHasErrors('nomor_identitas');

        $this->assertDatabaseHas('profil_peserta', [
            'pengguna_id' => $mahasiswa->id,
            'nomor_identitas' => $identitasAwal,
        ]);
    }

    public function test_snapshot_identitas_dibuat_saat_sesi_resmi_dimulai(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $ujian = Ujian::where('judul', 'Ujian Resmi EPT')->firstOrFail();
        $slot = $this->buatSlotUntukUjian($ujian, now()->subMinutes(5), 30);
        $this->buatPendaftaran($slot, $mahasiswa, StatusPendaftaranUjian::APPROVED);

        $this->post('/ujian/slot/'.$slot->id.'/mulai', [
            'jenis_perangkat' => 'desktop',
            'agen_pengguna_perangkat' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'swafoto' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertRedirect();

        $sesi = SesiUjian::where('slot_ujian_id', $slot->id)
            ->where('pengguna_id', $mahasiswa->id)
            ->firstOrFail();

        $this->assertSame(
            $mahasiswa->profilPeserta->nomor_identitas,
            $sesi->snapshot_identitas['nomor_identitas'] ?? null,
        );
    }

    public function test_tryout_dan_pendaftaran_gagal_tidak_mengunci_prodi(): void
    {
        $prodi = ProgramStudi::firstOrFail();
        $mahasiswa = Pengguna::create([
            'name' => 'Peserta Baru Tanpa Riwayat',
            'email' => 'peserta-baru-'.uniqid().'@ept.test',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
            'aktif' => true,
        ]);
        $mahasiswa->assignRole('peserta');
        $mahasiswa->profilPeserta()->create([
            'jenis_peserta' => 'mahasiswa',
            'nomor_identitas' => '77'.substr(uniqid(), -8),
            'fakultas_id' => $prodi->fakultas_id,
            'program_studi_id' => $prodi->id,
            'tahun_mulai' => 2022,
        ]);
        $this->post('/login', [
            'email' => $mahasiswa->email,
            'password' => 'password',
        ]);

        $ujianTryout = $this->buatUjianTryout();

        SesiUjian::create([
            'ujian_id' => $ujianTryout->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => now(),
        ]);

        $this->assertFalse($mahasiswa->fresh()->sudahMemakaiUjian());

        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $this->buatPendaftaran($slot, $mahasiswa, StatusPendaftaranUjian::REJECTED);

        $this->assertFalse($mahasiswa->fresh()->sudahMemakaiUjian());
    }

    public function test_retake_diperbolehkan_setelah_sesi_sebelumnya_selesai(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slotLama = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subDay()->setTime(8, 0));
        $this->buatPendaftaran($slotLama, $mahasiswa, StatusPendaftaranUjian::APPROVED);

        SesiUjian::create([
            'slot_ujian_id' => $slotLama->id,
            'ujian_id' => $slotLama->periodeUjian->ujian_id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subDay(),
            'diserahkan_pada' => now()->subDay()->addHour(),
        ]);

        $slotBaru = $this->buatSlotUntukUjian(
            $slotLama->periodeUjian->ujian,
            now()->addDays(5)->setTime(8, 0),
        );

        $this->post('/ujian/slot/'.$slotBaru->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'slot_ujian_id' => $slotBaru->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::PENDING->value,
        ]);
    }

    public function test_retake_ditolak_pada_periode_yang_sama_setelah_sesi_selesai(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slotLama = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $this->buatPendaftaran($slotLama, $mahasiswa, StatusPendaftaranUjian::APPROVED);
        $this->buatSesiUntukSlot($slotLama, $mahasiswa);

        $slotBaru = $this->buatSlotDalamPeriode($slotLama, now()->addDays(2)->setTime(8, 0));

        $this->post('/ujian/slot/'.$slotBaru->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect()
            ->assertSessionHas('error', 'Pendaftaran ulang hanya dapat dilakukan pada periode ujian yang berbeda.');

        $this->assertDatabaseMissing('pendaftaran_ujian', [
            'slot_ujian_id' => $slotBaru->id,
            'pengguna_id' => $mahasiswa->id,
        ]);
    }

    public function test_retake_ditolak_pada_periode_yang_sama_setelah_sesi_dihentikan(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slotLama = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $this->buatPendaftaran($slotLama, $mahasiswa, StatusPendaftaranUjian::APPROVED);
        $this->buatSesiUntukSlot($slotLama, $mahasiswa, StatusSesi::TERMINATED);

        $slotBaru = $this->buatSlotDalamPeriode($slotLama, now()->addDays(2)->setTime(8, 0));

        $this->post('/ujian/slot/'.$slotBaru->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect()
            ->assertSessionHas('error', 'Pendaftaran ulang hanya dapat dilakukan pada periode ujian yang berbeda.');

        $this->assertDatabaseMissing('pendaftaran_ujian', [
            'slot_ujian_id' => $slotBaru->id,
            'pengguna_id' => $mahasiswa->id,
        ]);
    }

    public function test_admin_tidak_dapat_menyetujui_retake_pada_periode_yang_sama(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slotLama = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $this->buatPendaftaran($slotLama, $mahasiswa, StatusPendaftaranUjian::APPROVED);
        $this->buatSesiUntukSlot($slotLama, $mahasiswa);

        $slotBaru = $this->buatSlotDalamPeriode($slotLama, now()->addDays(2)->setTime(8, 0));
        $pendaftaranKedua = $this->buatPendaftaran(
            $slotBaru,
            $mahasiswa,
            StatusPendaftaranUjian::PENDING,
        );

        $this->post('/logout');
        $this->masukSebagai('admin');

        $this->patch('/admin/pendaftaran-ujian/'.$pendaftaranKedua->id.'/setujui')
            ->assertRedirect()
            ->assertSessionHas('error', 'Peserta sudah memiliki pendaftaran pada periode ujian yang sama.');

        $this->assertSame(
            StatusPendaftaranUjian::PENDING,
            $pendaftaranKedua->fresh()->status,
        );
    }

    public function test_admin_tidak_dapat_menyetujui_pendaftaran_yang_bentrok(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slotPertama = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $slotKedua = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $this->buatPendaftaran($slotPertama, $mahasiswa, StatusPendaftaranUjian::APPROVED);
        $pendaftaranKedua = $this->buatPendaftaran($slotKedua, $mahasiswa, StatusPendaftaranUjian::PENDING);

        $this->post('/logout');
        $this->masukSebagai('admin');

        $this->patch('/admin/pendaftaran-ujian/'.$pendaftaranKedua->id.'/setujui')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertStringContainsString('Jadwal bentrok', (string) session('error'));
        $this->assertSame(StatusPendaftaranUjian::PENDING, $pendaftaranKedua->fresh()->status);
    }

    public function test_bukti_pembayaran_hanya_dapat_diakses_pemilik_dan_admin(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();

        $pendaftaran = PendaftaranUjian::where('slot_ujian_id', $slot->id)
            ->where('pengguna_id', $mahasiswa->id)
            ->firstOrFail();

        $url = route('media.privat', ['path' => $pendaftaran->lokasi_bukti_pembayaran]);

        $this->get($url)->assertOk();

        $this->post('/logout');
        $this->masukSebagai('dosen');
        $this->get($url)->assertForbidden();

        $this->post('/logout');
        $this->masukSebagai('admin');
        $this->get($url)->assertOk();
    }

    public function test_halaman_approval_dapat_menampilkan_ringkasan_status_hangus(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->subDay()->setTime(8, 0));
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $this->buatPendaftaran($slot, $mahasiswa, StatusPendaftaranUjian::EXPIRED);

        $page = $this->get('/admin/pendaftaran-ujian/approval?f_status=expired')
            ->assertOk()
            ->inertiaPage();

        $baris = collect($page['props']['ringkasanUjian']['data'])
            ->firstWhere('id', $slot->periodeUjian->ujian_id);

        $this->assertNotNull($baris);
        $this->assertSame(1, $baris['expiredCount']);
    }

    public function test_ujian_offline_tidak_ditandai_no_show_otomatis(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlotOffline(now()->subDay()->setTime(8, 0));
        $pendaftaran = $this->buatPendaftaran($slot, $mahasiswa, StatusPendaftaranUjian::APPROVED);

        app(TandaiPendaftaranKedaluwarsaAction::class)->execute();

        $this->assertSame(StatusPendaftaranUjian::APPROVED, $pendaftaran->fresh()->status);
    }

    public function test_ujian_offline_tidak_dapat_memulai_sesi_online(): void
    {
        $this->travelTo(now()->setTime(10, 0));

        try {
            $mahasiswa = $this->masukSebagai('peserta');
            $slot = $this->buatSlotOffline(now());
            $this->buatPendaftaran($slot, $mahasiswa, StatusPendaftaranUjian::APPROVED);

            $pesan = 'Ujian ini dilaksanakan secara offline. Hadir sesuai jadwal ujian.';

            $this->get('/ujian/slot/'.$slot->id.'/pemeriksaan-awal')
                ->assertRedirect(route('ujian.jadwal'))
                ->assertSessionHas('error', $pesan);

            $this->post('/ujian/slot/'.$slot->id.'/mulai', [
                'swafoto' => UploadedFile::fake()->image('selfie.jpg'),
            ])->assertSessionHas('error', $pesan);

            $this->assertSame(0, SesiUjian::where('slot_ujian_id', $slot->id)->count());
        } finally {
            $this->travelBack();
        }
    }

    public function test_retake_offline_ditolak_pada_periode_yang_sama(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slotLama = $this->buatSlotOffline(now()->subDay()->setTime(8, 0));
        $this->buatPendaftaran($slotLama, $mahasiswa, StatusPendaftaranUjian::APPROVED);

        app(TandaiPendaftaranKedaluwarsaAction::class)->execute();

        $slotBaru = $this->buatSlotDalamPeriode($slotLama, now()->addDay()->setTime(8, 0));

        $this->post('/ujian/slot/'.$slotBaru->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect()
            ->assertSessionHas('error', 'Pendaftaran ulang hanya dapat dilakukan pada periode ujian yang berbeda.');

        $this->assertDatabaseMissing('pendaftaran_ujian', [
            'slot_ujian_id' => $slotBaru->id,
            'pengguna_id' => $mahasiswa->id,
        ]);
    }

    public function test_retake_offline_diperbolehkan_pada_periode_yang_berbeda(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slotLama = $this->buatSlotOffline(now()->subDay()->setTime(8, 0));
        $this->buatPendaftaran($slotLama, $mahasiswa, StatusPendaftaranUjian::APPROVED);

        app(TandaiPendaftaranKedaluwarsaAction::class)->execute();

        $slotBaru = $this->buatSlotUntukUjian(
            $slotLama->periodeUjian->ujian,
            now()->addDays(5)->setTime(8, 0),
        );

        $this->post('/ujian/slot/'.$slotBaru->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('pendaftaran_ujian', [
            'slot_ujian_id' => $slotBaru->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => StatusPendaftaranUjian::PENDING->value,
        ]);
    }

    public function test_catatan_periode_pendaftaran_disimpan_tersanitasi(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::firstOrFail();
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Sanitasi Catatan Pendaftaran',
            'mode' => ModeUjian::OFFICIAL->value,
            'pelaksanaan' => PelaksanaanUjian::OFFLINE->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Sanitasi Catatan',
            'tanggal_mulai' => now()->addDays(60)->toDateString(),
            'tanggal_selesai' => now()->addDays(62)->toDateString(),
            'aktif' => true,
        ]);

        $this->post('/admin/pendaftaran-ujian', [
            'periode_ujian_id' => $periodeUjian->id,
            'nama' => 'Pendaftaran Sanitasi Catatan',
            'tanggal_dibuka' => now()->subDay()->toDateString(),
            'jam_dibuka' => '08:00',
            'tanggal_ditutup' => now()->addDay()->toDateString(),
            'jam_ditutup' => '16:00',
            'aktif' => true,
            'catatan' => '<p><strong>Catatan</strong> pembayaran</p><script>alert(1)</script>',
        ])->assertRedirect();

        $periode = PeriodePendaftaranUjian::where('periode_ujian_id', $periodeUjian->id)->firstOrFail();

        $this->assertStringContainsString('<strong>Catatan</strong>', (string) $periode->catatan);
        $this->assertStringNotContainsString('<script', (string) $periode->catatan);
    }

    public function test_filter_closed_tidak_memasukkan_periode_nonaktif(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::firstOrFail();
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Filter Closed Nonaktif',
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $periodeUjianA = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Filter A',
            'tanggal_mulai' => now()->addDays(30)->toDateString(),
            'tanggal_selesai' => now()->addDays(32)->toDateString(),
            'aktif' => true,
        ]);
        $periodeUjianB = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Filter B',
            'tanggal_mulai' => now()->addDays(40)->toDateString(),
            'tanggal_selesai' => now()->addDays(42)->toDateString(),
            'aktif' => true,
        ]);
        $closed = PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periodeUjianA->id,
            'nama' => 'Pendaftaran Closed',
            'tanggal_dibuka' => now()->subDays(3)->toDateString(),
            'jam_dibuka' => '08:00:00',
            'tanggal_ditutup' => now()->subDays(2)->toDateString(),
            'jam_ditutup' => '17:00:00',
            'aktif' => true,
        ]);
        $inactive = PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periodeUjianB->id,
            'nama' => 'Pendaftaran Nonaktif',
            'tanggal_dibuka' => now()->subDays(3)->toDateString(),
            'jam_dibuka' => '08:00:00',
            'tanggal_ditutup' => now()->subDays(2)->toDateString(),
            'jam_ditutup' => '17:00:00',
            'aktif' => false,
        ]);

        $pageClosed = $this->get('/admin/pendaftaran-ujian?f_program_tes_id='.$programTes->id.'&f_status=closed')
            ->assertOk()
            ->inertiaPage();
        $idsClosed = collect($pageClosed['props']['periodePendaftaranUjian']['data'])->pluck('id');

        $this->assertContains($closed->id, $idsClosed);
        $this->assertNotContains($inactive->id, $idsClosed);

        $pageInactive = $this->get('/admin/pendaftaran-ujian?f_program_tes_id='.$programTes->id.'&f_status=inactive')
            ->assertOk()
            ->inertiaPage();
        $idsInactive = collect($pageInactive['props']['periodePendaftaranUjian']['data'])->pluck('id');

        $this->assertContains($inactive->id, $idsInactive);
        $this->assertNotContains($closed->id, $idsInactive);
    }

    public function test_tolak_pendaftaran_dengan_catatan_kosong_menyimpan_null_dan_catatan_panjang_tidak_dipotong(): void
    {
        $this->masukSebagai('admin');

        $slotKosong = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $pendaftaranKosong = $this->buatPendaftaran($slotKosong, $mahasiswa);

        $this->patch('/admin/pendaftaran-ujian/'.$pendaftaranKosong->id.'/tolak', [
            'catatan_admin' => '<p><br></p>',
        ])->assertRedirect();

        $this->assertSame(StatusPendaftaranUjian::REJECTED, $pendaftaranKosong->fresh()->status);
        $this->assertNull($pendaftaranKosong->fresh()->catatan_admin);

        $slotPanjang = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDays(2)->setTime(8, 0));
        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();
        $pendaftaranPanjang = $this->buatPendaftaran($slotPanjang, $dosen);
        $catatanPanjang = str_repeat('a', 600);

        $this->patch('/admin/pendaftaran-ujian/'.$pendaftaranPanjang->id.'/tolak', [
            'catatan_admin' => $catatanPanjang,
        ])->assertRedirect();

        $this->assertStringContainsString($catatanPanjang, (string) $pendaftaranPanjang->fresh()->catatan_admin);
    }

    public function test_admin_tidak_dapat_menyetujui_pendaftaran_di_luar_lingkup_prodi(): void
    {
        $this->masukSebagai('admin');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));
        $ujian = $slot->periodeUjian->ujian;
        $ujian->update(['lingkup' => LingkupUjian::PRODI->value]);
        $ujian->programStudi()->sync([]);

        $mahasiswa = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $pendaftaran = $this->buatPendaftaran($slot, $mahasiswa);

        $this->patch('/admin/pendaftaran-ujian/'.$pendaftaran->id.'/setujui')
            ->assertRedirect()
            ->assertSessionHas('error', 'Ujian ini tidak tersedia untuk program studi Anda.');

        $this->assertSame(StatusPendaftaranUjian::PENDING, $pendaftaran->fresh()->status);
    }

    public function test_halaman_approval_dan_bulk_tolak_menolak_ujian_tryout(): void
    {
        $this->masukSebagai('admin');
        $tryout = $this->buatUjianTryout();

        $this->get('/admin/pendaftaran-ujian/approval?ujian_id='.$tryout->id)
            ->assertRedirect()
            ->assertSessionHasErrors('ujian_id');

        $this->post('/logout');
        $this->masukSebagai('superadmin');

        $this->patch('/admin/pendaftaran-ujian/bulk/tolak-semua', [
            'ujian_id' => $tryout->id,
            'catatan_admin' => 'Tidak boleh memproses ujian tryout.',
        ])->assertRedirect()->assertSessionHasErrors('ujian_id');
    }

    public function test_bukti_pembayaran_dapat_diakses_role_dengan_permission_approval_tanpa_role_admin(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');
        $slot = $this->buatSlot(ModeUjian::OFFICIAL->value, now()->addDay()->setTime(8, 0));

        $this->post('/ujian/slot/'.$slot->id.'/pendaftaran', [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();

        $pendaftaran = PendaftaranUjian::where('slot_ujian_id', $slot->id)
            ->where('pengguna_id', $mahasiswa->id)
            ->firstOrFail();
        $url = route('media.privat', ['path' => $pendaftaran->lokasi_bukti_pembayaran]);

        $role = Role::create(['name' => 'verifikator-pendaftaran', 'guard_name' => 'web']);
        $role->syncPermissions(['admin.pendaftaran-ujian.approval']);
        $verifikator = Pengguna::factory()->create();
        $verifikator->assignRole($role);

        $this->post('/logout');
        $this->actingAs($verifikator)->get($url)->assertOk();
    }
}
