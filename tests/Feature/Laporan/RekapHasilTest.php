<?php

namespace Tests\Feature\Laporan;

use App\Enums\StatusSesi;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\Role;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class RekapHasilTest extends TestCase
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

    private function buatSesi(StatusSesi $status, string $dimulaiPada, ?SlotUjian $slot = null): SesiUjian
    {
        $pengguna = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        return SesiUjian::create([
            'slot_ujian_id' => $slot?->id,
            'ujian_id' => $ujian->id,
            'pengguna_id' => $pengguna->id,
            'status' => $status,
            'dimulai_pada' => Carbon::parse($dimulaiPada),
            'diserahkan_pada' => $status === StatusSesi::SUBMITTED
                ? Carbon::parse($dimulaiPada)->addHour()
                : null,
            'skor_total' => 80,
            'skor_total_maksimum' => 100,
            'tingkat_cefr' => 'B1',
            'label_tingkat' => 'Good',
            'lulus' => true,
            'jumlah_pelanggaran' => 2,
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/laporan/hasil')->assertRedirect('/login');
    }

    public function test_peserta_tidak_dapat_mengakses_rekap_hasil(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/laporan/hasil')->assertForbidden();
    }

    public function test_admin_mendapat_rekap_hasil_terpaginasi(): void
    {
        $this->masukSebagai('admin');

        $page = $this->get('/admin/laporan/hasil')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/Laporan/RekapHasil/index', $page['component']);
        $this->assertArrayHasKey('data', $page['props']['sesiUjian']);
        $this->assertArrayHasKey('total', $page['props']['sesiUjian']);
        $this->assertArrayHasKey('programTes', $page['props']);
        $this->assertArrayHasKey('ujian', $page['props']);
        $this->assertArrayHasKey('periodeUjian', $page['props']);
        $this->assertArrayHasKey('statuses', $page['props']);
        $this->assertSame('online', $page['props']['filters']['pelaksanaan']);
    }

    public function test_rekap_hasil_tidak_mengirim_snapshot_sesi_dan_field_pengguna_berlebih(): void
    {
        $this->masukSebagai('admin');
        $sesi = $this->buatSesi(StatusSesi::SUBMITTED, '2032-05-01 09:00:00');

        $sesi->update([
            'snapshot_identitas' => ['nama' => 'Snapshot'],
            'snapshot_penilaian' => ['aturan' => []],
        ]);
        $sesi->pengguna->update([
            'google_id' => 'google-rahasia',
            'nomor_telepon' => '08123456789',
        ]);

        $page = $this->get('/admin/laporan/hasil')->assertOk()->inertiaPage();
        $row = collect($page['props']['sesiUjian']['data'])->firstWhere('id', $sesi->id);

        $this->assertNotNull($row);
        $this->assertArrayNotHasKey('snapshot_identitas', $row);
        $this->assertArrayNotHasKey('snapshot_penilaian', $row);
        $this->assertArrayNotHasKey('google_id', $row['pengguna']);
        $this->assertArrayNotHasKey('nomor_telepon', $row['pengguna']);
    }

    public function test_custom_role_dengan_permission_preview_dapat_membuka_preview_tanpa_role_admin(): void
    {
        $sesi = $this->buatSesi(StatusSesi::SUBMITTED, '2032-05-02 09:00:00');

        $role = Role::create(['name' => 'peninjau-hasil', 'guard_name' => 'web']);
        $role->syncPermissions(['admin.laporan.hasil.preview']);
        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole($role);

        $this->actingAs($pengguna)
            ->get(route('admin.laporan.hasil.preview', $sesi->id))
            ->assertOk();
    }

    public function test_preview_hasil_tidak_sah_mempertahankan_query_filter(): void
    {
        $this->masukSebagai('admin');
        $sesi = $this->buatSesi(StatusSesi::SUBMITTED, '2032-05-03 09:00:00');
        $sesi->update(['status_tinjauan' => 'tidak_sah']);

        $response = $this->get(route('admin.laporan.hasil.preview', [
            'sesiUjian' => $sesi->id,
            'pelaksanaan' => 'offline',
            'f_status' => 'submitted',
        ]))->assertRedirect();

        $location = (string) $response->headers->get('Location');

        $this->assertStringContainsString('pelaksanaan=offline', $location);
        $this->assertStringContainsString('f_status=submitted', $location);
    }

    public function test_rekap_hasil_memfilter_pelaksanaan_online_dan_offline(): void
    {
        $this->masukSebagai('admin');

        $sesiOnline = $this->buatSesi(StatusSesi::SUBMITTED, '2032-01-01 09:00:00');

        $ujianOffline = Ujian::create([
            'program_tes_id' => $sesiOnline->ujian->program_tes_id,
            'judul' => 'Ujian Offline Rekap Hasil',
            'mode' => 'official',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
            'durasi_menit' => 90,
            'aktif' => true,
        ]);
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujianOffline->id,
            'judul' => 'Periode Offline Rekap',
            'tanggal_mulai' => '2032-01-02',
            'tanggal_selesai' => '2032-01-02',
            'aktif' => true,
        ]);
        $slot = SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => '2032-01-02',
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '11:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        $sesiOffline = SesiUjian::create([
            'slot_ujian_id' => $slot->id,
            'ujian_id' => $ujianOffline->id,
            'pengguna_id' => $sesiOnline->pengguna_id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => Carbon::parse('2032-01-02 09:00:00'),
            'diserahkan_pada' => Carbon::parse('2032-01-02 10:00:00'),
            'skor_total' => 85,
            'skor_total_maksimum' => 100,
            'tingkat_cefr' => 'B2',
            'label_tingkat' => 'Good',
            'lulus' => true,
            'jumlah_pelanggaran' => 0,
        ]);

        $pageDefault = $this->get('/admin/laporan/hasil')
            ->assertOk()
            ->inertiaPage();
        $idsDefault = collect($pageDefault['props']['sesiUjian']['data'])->pluck('id');

        $this->assertSame('online', $pageDefault['props']['filters']['pelaksanaan']);
        $this->assertTrue($idsDefault->contains($sesiOnline->id));
        $this->assertFalse($idsDefault->contains($sesiOffline->id));

        $pageOffline = $this->get('/admin/laporan/hasil?pelaksanaan=offline')
            ->assertOk()
            ->inertiaPage();
        $idsOffline = collect($pageOffline['props']['sesiUjian']['data'])->pluck('id');

        $this->assertSame('offline', $pageOffline['props']['filters']['pelaksanaan']);
        $this->assertTrue($idsOffline->contains($sesiOffline->id));
        $this->assertFalse($idsOffline->contains($sesiOnline->id));

        $pageOnline = $this->get('/admin/laporan/hasil?pelaksanaan=online')
            ->assertOk()
            ->inertiaPage();
        $idsOnline = collect($pageOnline['props']['sesiUjian']['data'])->pluck('id');

        $this->assertSame('online', $pageOnline['props']['filters']['pelaksanaan']);
        $this->assertTrue($idsOnline->contains($sesiOnline->id));
        $this->assertFalse($idsOnline->contains($sesiOffline->id));
    }

    public function test_rekap_hasil_menolak_pelaksanaan_tidak_dikenal(): void
    {
        $this->masukSebagai('admin');

        $this->get('/admin/laporan/hasil?pelaksanaan=hybrid')
            ->assertSessionHasErrors('pelaksanaan');
    }

    public function test_rekap_hasil_memfilter_tanggal_ujian(): void
    {
        $this->masukSebagai('admin');

        $this->buatSesi(StatusSesi::SUBMITTED, '2031-02-01 09:00:00');
        $this->buatSesi(StatusSesi::TERMINATED, '2031-02-02 09:00:00');

        $page = $this->get('/admin/laporan/hasil?f_tanggal_mulai=2031-02-01&f_tanggal_selesai=2031-02-01')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $page['props']['sesiUjian']['total']);
        $this->assertSame('submitted', $page['props']['sesiUjian']['data'][0]['status']);
        $this->assertStringStartsWith('2031-02-01', $page['props']['sesiUjian']['data'][0]['dimulai_pada']);
    }

    public function test_rekap_hasil_memfilter_periode_ujian(): void
    {
        $this->masukSebagai('admin');

        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        $periodeA = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Rekap A',
            'tanggal_mulai' => '2031-03-01',
            'tanggal_selesai' => '2031-03-02',
            'aktif' => true,
        ]);
        $periodeB = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Rekap B',
            'tanggal_mulai' => '2031-03-03',
            'tanggal_selesai' => '2031-03-04',
            'aktif' => true,
        ]);

        $slotA = SlotUjian::create([
            'periode_ujian_id' => $periodeA->id,
            'tanggal' => '2031-03-01',
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        $slotB = SlotUjian::create([
            'periode_ujian_id' => $periodeB->id,
            'tanggal' => '2031-03-03',
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        $sesiA = $this->buatSesi(StatusSesi::SUBMITTED, '2031-03-01 09:00:00', $slotA);
        $this->buatSesi(StatusSesi::SUBMITTED, '2031-03-03 09:00:00', $slotB);

        $page = $this->get('/admin/laporan/hasil?f_periode_ujian_id='.$periodeA->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $page['props']['sesiUjian']['total']);
        $this->assertSame($sesiA->id, $page['props']['sesiUjian']['data'][0]['id']);
    }

    public function test_rekap_hasil_default_menampilkan_tanggal_ujian_terbaru(): void
    {
        $this->masukSebagai('admin');

        $this->buatSesi(StatusSesi::SUBMITTED, '2031-04-01 09:00:00');
        $terbaru = $this->buatSesi(StatusSesi::SUBMITTED, '2031-04-02 09:00:00');

        $page = $this->get('/admin/laporan/hasil')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(
            $terbaru->id,
            $page['props']['sesiUjian']['data'][0]['id'],
        );
    }

    public function test_admin_dapat_mengekspor_rekap_hasil_excel(): void
    {
        Excel::fake();
        $this->travelTo(Carbon::parse('2026-12-02 10:00:00'));
        $this->masukSebagai('admin');

        $this->buatSesi(StatusSesi::SUBMITTED, '2031-02-01 09:00:00');

        $this->get('/admin/laporan/hasil/ekspor?f_tanggal_mulai=2031-02-01&f_tanggal_selesai=2031-02-01')
            ->assertOk();

        Excel::assertDownloaded('rekap-hasil-20261202-100000.xlsx');
    }

    public function test_peserta_tidak_dapat_mengekspor_rekap_hasil(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/laporan/hasil/ekspor')->assertForbidden();
    }
}
