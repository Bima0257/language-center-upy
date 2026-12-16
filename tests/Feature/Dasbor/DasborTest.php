<?php

namespace Tests\Feature\Dasbor;

use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\Permission;
use App\Models\ProgramTes;
use App\Models\Role;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
        $pengguna = Pengguna::where('email', $peran.'@ept.test')->first();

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
        $this->assertArrayNotHasKey('statistikSistem', $page['props']);

        $tren = $page['props']['trenKelulusan'];

        $this->assertCount(count($tren['labels']), $tren['lulus']);
        $this->assertCount(count($tren['labels']), $tren['persentase']);
        $this->assertLessThanOrEqual(6, count($tren['labels']));
    }

    public function test_superadmin_dasbor_memuat_statistik_sistem(): void
    {
        $this->masukSebagai('superadmin');

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();

        $this->assertArrayHasKey('statistikSistem', $page['props']);

        $statistik = $page['props']['statistikSistem'];

        $this->assertSame(Pengguna::count(), $statistik['totalPengguna']);
        $this->assertSame(Pengguna::where('aktif', true)->count(), $statistik['penggunaAktif']);
        $this->assertSame(Role::count(), $statistik['totalRole']);
        $this->assertGreaterThanOrEqual(0, $statistik['aktivitasMingguIni']);
    }

    public function test_admin_dasbor_menghitung_kelulusan_ujian_resmi(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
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

    public function test_admin_dasbor_menampilkan_tren_kelulusan_per_periode_ujian(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();
        $ujian = Ujian::firstOrFail();

        $periodeA = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Tren A',
            'tanggal_mulai' => now()->addYears(2)->toDateString(),
            'tanggal_selesai' => now()->addYears(2)->addDay()->toDateString(),
            'aktif' => true,
        ]);
        $slotA = SlotUjian::create([
            'periode_ujian_id' => $periodeA->id,
            'tanggal' => $periodeA->tanggal_mulai->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        SesiUjian::create([
            'slot_ujian_id' => $slotA->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subMinutes(30),
            'diserahkan_pada' => now(),
            'lulus' => true,
        ]);

        $periodeB = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Tren B',
            'tanggal_mulai' => now()->addYears(2)->addMonth()->toDateString(),
            'tanggal_selesai' => now()->addYears(2)->addMonth()->addDay()->toDateString(),
            'aktif' => true,
        ]);
        $slotB = SlotUjian::create([
            'periode_ujian_id' => $periodeB->id,
            'tanggal' => $periodeB->tanggal_mulai->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        SesiUjian::create([
            'slot_ujian_id' => $slotB->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subMinutes(30),
            'diserahkan_pada' => now(),
            'lulus' => true,
        ]);
        SesiUjian::create([
            'slot_ujian_id' => $slotB->id,
            'pengguna_id' => $dosen->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subMinutes(30),
            'diserahkan_pada' => now(),
            'lulus' => false,
        ]);

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();
        $tren = $page['props']['trenKelulusan'];
        $labels = $tren['labels'];

        $indexA = array_search($periodeA->judul, $labels, true);
        $indexB = array_search($periodeB->judul, $labels, true);

        $this->assertNotFalse($indexA);
        $this->assertNotFalse($indexB);
        $this->assertSame(1, $tren['lulus'][$indexA]);
        $this->assertSame(100, $tren['persentase'][$indexA]);
        $this->assertSame(1, $tren['lulus'][$indexB]);
        $this->assertSame(50, $tren['persentase'][$indexB]);
    }

    public function test_ringkasan_dan_tren_kelulusan_memakai_rentang_enam_bulan_yang_sama(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $ujian = Ujian::firstOrFail();

        $halamanAwal = $this->get('/dasbor')->assertOk()->inertiaPage();
        $ringkasanAwal = $halamanAwal['props']['ringkasanKelulusan'];
        $jumlahLabelAwal = count($halamanAwal['props']['trenKelulusan']['labels']);

        foreach (range(1, 7) as $index) {
            $periode = PeriodeUjian::create([
                'ujian_id' => $ujian->id,
                'judul' => 'Periode Rentang '.$index,
                'tanggal_mulai' => now()->subDays(10 - $index)->toDateString(),
                'tanggal_selesai' => now()->subDays(10 - $index)->addDay()->toDateString(),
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
            SesiUjian::create([
                'slot_ujian_id' => $slot->id,
                'pengguna_id' => $peserta->id,
                'status' => StatusSesi::SUBMITTED,
                'dimulai_pada' => now()->subMinutes(30),
                'diserahkan_pada' => now(),
                'lulus' => true,
            ]);
        }

        $periodeLama = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Lama Di Luar Enam Bulan',
            'tanggal_mulai' => now()->subMonths(8)->toDateString(),
            'tanggal_selesai' => now()->subMonths(8)->addDay()->toDateString(),
            'aktif' => true,
        ]);
        $slotLama = SlotUjian::create([
            'periode_ujian_id' => $periodeLama->id,
            'tanggal' => now()->subMonths(8)->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        SesiUjian::create([
            'slot_ujian_id' => $slotLama->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subMonths(8),
            'diserahkan_pada' => now()->subMonths(8),
            'lulus' => true,
        ]);

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();
        $ringkasan = $page['props']['ringkasanKelulusan'];
        $tren = $page['props']['trenKelulusan'];

        $this->assertCount($jumlahLabelAwal + 7, $tren['labels']);
        $this->assertSame($ringkasanAwal['total'] + 7, $ringkasan['total']);
        $this->assertSame($ringkasanAwal['lulus'] + 7, $ringkasan['lulus']);
        $this->assertSame($ringkasan['lulus'], array_sum($tren['lulus']));
        $this->assertNotContains($periodeLama->judul, $tren['labels']);
    }

    public function test_admin_dasbor_menghitung_pendaftaran_pending(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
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

    public function test_dasbor_peserta_memuat_jadwal_ujian_resmi(): void
    {
        $this->masukSebagai('peserta');

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();

        $this->assertArrayHasKey('jadwalUjianResmi', $page['props']);
        $this->assertNotEmpty($page['props']['jadwalUjianResmi']);

        $slot = $page['props']['jadwalUjianResmi'][0];

        $this->assertArrayHasKey('id', $slot);
        $this->assertArrayHasKey('ujian_id', $slot);
        $this->assertArrayHasKey('tanggal', $slot);
        $this->assertArrayHasKey('waktu_mulai', $slot);
        $this->assertArrayHasKey('waktu_selesai', $slot);
        $this->assertArrayHasKey('kapasitas_peserta', $slot);
        $this->assertArrayHasKey('pendaftaran_disetujui_count', $slot);
        $this->assertArrayHasKey('pendaftaran_pending_count', $slot);
        $this->assertArrayHasKey('pendaftaran_terbuka', $slot);
        $this->assertArrayHasKey('pendaftaran_status', $slot);
    }

    public function test_dasbor_peserta_memuat_statistik_dan_jadwal_mendatang(): void
    {
        $peserta = $this->masukSebagai('peserta');
        $ujianTryout = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();
        $slotUjian = SlotUjian::query()
            ->whereDate('tanggal', '>', now()->toDateString())
            ->first()
            ?? SlotUjian::query()
                ->whereDate('tanggal', now()->toDateString())
                ->whereTime('waktu_selesai', '>=', now()->format('H:i:s'))
                ->firstOrFail();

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

    public function test_custom_role_dengan_parent_admin_mendapat_data_dasbor_admin(): void
    {
        $role = Role::create(['name' => 'operator-dasbor', 'guard_name' => 'web']);
        $role->parents()->attach(Role::findByName('admin')->id);

        $pengguna = Pengguna::factory()->create(['email' => 'operator-dasbor@ept.test']);
        $pengguna->assignRole($role);

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();

        $this->assertSame('admin', $page['props']['auth']['portal']);
        $this->assertArrayHasKey('trenKelulusan', $page['props']);
        $this->assertArrayHasKey('jumlahSesiAktif', $page['props']);
    }

    public function test_custom_role_tanpa_permission_mendapat_portal_none(): void
    {
        $role = Role::create(['name' => 'tanpa-akses', 'guard_name' => 'web']);
        $pengguna = Pengguna::factory()->create(['email' => 'tanpa-akses@ept.test']);
        $pengguna->assignRole($role);

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();

        $this->assertSame('none', $page['props']['auth']['portal']);
        $this->assertArrayNotHasKey('trenKelulusan', $page['props']);
        $this->assertArrayNotHasKey('sesiTerbaru', $page['props']);
    }

    public function test_admin_dasbor_aktivitas_terbaru_tidak_memuat_log_superadmin(): void
    {
        $admin = $this->masukSebagai('admin');
        $superadmin = Pengguna::where('email', 'superadmin@ept.test')->firstOrFail();

        activity()->causedBy($superadmin)->event('superadmin_action')->log('Log superadmin rahasia');
        activity()->causedBy($admin)->event('admin_action')->log('Log admin terlihat');

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();
        $deskripsi = collect($page['props']['aktivitasTerbaru'])->pluck('description');

        $this->assertFalse($deskripsi->contains('Log superadmin rahasia'));
        $this->assertTrue($deskripsi->contains('Log admin terlihat'));
    }

    public function test_admin_dasbor_menghilangkan_data_tanpa_permission(): void
    {
        $role = Role::create(['name' => 'operator-terbatas', 'guard_name' => 'web']);
        $role->parents()->attach(Role::findByName('admin')->id);
        $role->deniedPermissions()->attach(
            Permission::query()
                ->whereIn('name', ['admin.pendaftaran-ujian.approval', 'admin.laporan.hasil'])
                ->pluck('id')
                ->all(),
        );

        $pengguna = Pengguna::factory()->create(['email' => 'operator-terbatas@ept.test']);
        $pengguna->assignRole($role);

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();

        $this->assertSame('admin', $page['props']['auth']['portal']);
        $this->assertArrayNotHasKey('jumlahPendaftaranPending', $page['props']);
        $this->assertArrayNotHasKey('trenKelulusan', $page['props']);
        $this->assertArrayNotHasKey('ringkasanKelulusan', $page['props']);
        $this->assertArrayHasKey('jumlahSesiAktif', $page['props']);
    }

    public function test_kelulusan_resmi_tidak_menghitung_sesi_tidak_sah(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $ujian = Ujian::firstOrFail();

        $halamanAwal = $this->get('/dasbor')->assertOk()->inertiaPage();
        $ringkasanAwal = $halamanAwal['props']['ringkasanKelulusan'];

        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Tidak Sah',
            'tanggal_mulai' => now()->addYears(5)->toDateString(),
            'tanggal_selesai' => now()->addYears(5)->addDay()->toDateString(),
            'aktif' => true,
        ]);
        $slot = SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => $periode->tanggal_mulai->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        SesiUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'status_tinjauan' => 'tidak_sah',
            'dimulai_pada' => now()->subMinutes(30),
            'diserahkan_pada' => now(),
            'lulus' => true,
        ]);

        $halamanAkhir = $this->get('/dasbor')->assertOk()->inertiaPage();
        $ringkasanAkhir = $halamanAkhir['props']['ringkasanKelulusan'];
        $tren = $halamanAkhir['props']['trenKelulusan'];

        $this->assertSame($ringkasanAwal['total'], $ringkasanAkhir['total']);
        $this->assertSame($ringkasanAwal['lulus'], $ringkasanAkhir['lulus']);
        $this->assertNotContains($periode->judul, $tren['labels']);
    }

    public function test_jadwal_mendatang_tidak_menampilkan_slot_hari_ini_yang_sudah_selesai(): void
    {
        $this->masukSebagai('admin');
        $ujian = Ujian::firstOrFail();
        $tanggal = Carbon::today();

        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Slot Lampau',
            'tanggal_mulai' => $tanggal->toDateString(),
            'tanggal_selesai' => $tanggal->copy()->addDay()->toDateString(),
            'aktif' => true,
        ]);
        $slot = SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => $tanggal->toDateString(),
            'waktu_mulai' => '00:00:00',
            'waktu_selesai' => '00:00:01',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        $page = $this->get('/dasbor')->assertOk()->inertiaPage();
        $ids = collect($page['props']['jadwalMendatang'])->pluck('id');

        $this->assertFalse($ids->contains($slot->id));
    }

    public function test_pendaftaran_pending_tidak_menghitung_ujian_non_resmi(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $programTes = ProgramTes::firstOrFail();

        $sebelum = $this->get('/dasbor')->assertOk()->inertiaPage()['props']['jumlahPendaftaranPending'];

        $ujianTryout = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Tryout Slot Dashboard',
            'deskripsi' => 'Tryout untuk test pending.',
            'mode' => 'tryout',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujianTryout->id,
            'judul' => 'Periode Tryout Dashboard',
            'tanggal_mulai' => now()->addDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
            'aktif' => true,
        ]);
        $slot = SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => now()->addDay()->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::PENDING,
            'lokasi_bukti_pembayaran' => 'payments/tryout-dashboard.png',
        ]);

        $sesudah = $this->get('/dasbor')->assertOk()->inertiaPage()['props']['jumlahPendaftaranPending'];

        $this->assertSame($sebelum, $sesudah);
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
