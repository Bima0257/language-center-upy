<?php

namespace Tests\Feature\Laporan;

use App\Enums\StatusSesi;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\Role;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class LaporanSesiTest extends TestCase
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

    private function buatSesi(StatusSesi $status, string $createdAt): SesiUjian
    {
        $pengguna = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        $sesi = SesiUjian::create([
            'ujian_id' => $ujian->id,
            'pengguna_id' => $pengguna->id,
            'status' => $status,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => $status === StatusSesi::SUBMITTED ? now() : null,
            'skor_total' => 80,
            'skor_total_maksimum' => 100,
        ]);

        $sesi->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        return $sesi->fresh();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/laporan/sesi')->assertRedirect('/login');
    }

    public function test_peserta_tidak_dapat_mengakses_laporan_sesi(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/laporan/sesi')->assertForbidden();
    }

    public function test_admin_mendapat_daftar_sesi_terpaginasi(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();

        $groupingPage = $this->get('/admin/laporan/sesi')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/Laporan/LaporanSesi/index', $groupingPage['component']);
        $this->assertArrayHasKey('ringkasanProgramTes', $groupingPage['props']);
        $this->assertNull($groupingPage['props']['programTesTerpilihId']);
        $this->assertSame([], $groupingPage['props']['sesiUjian']['data']);

        $page = $this->get('/admin/laporan/sesi?program_tes_id='.$programTes->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/Laporan/LaporanSesi/index', $page['component']);
        $this->assertArrayHasKey('data', $page['props']['sesiUjian']);
        $this->assertArrayHasKey('total', $page['props']['sesiUjian']);
        $this->assertArrayHasKey('programTes', $page['props']);
        $this->assertArrayHasKey('ujian', $page['props']);
        $this->assertArrayHasKey('periodeUjian', $page['props']);
        $this->assertArrayHasKey('statuses', $page['props']);
        $this->assertSame($programTes->id, $page['props']['programTesTerpilihId']);
        $this->assertSame('EPT', $page['props']['programTesTerpilih']['nama']);
    }

    public function test_laporan_sesi_grouping_menghitung_semua_status(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $this->buatSesi(StatusSesi::SUBMITTED, '2030-04-01 09:00:00');
        $this->buatSesi(StatusSesi::TERMINATED, '2030-04-01 09:05:00');
        $this->buatSesi(StatusSesi::IN_PROGRESS, '2030-04-01 09:10:00');
        $this->buatSesi(StatusSesi::PENDING, '2030-04-01 09:15:00');

        $page = $this->get('/admin/laporan/sesi?f_tanggal_mulai=2030-04-01&f_tanggal_selesai=2030-04-01')
            ->assertOk()
            ->inertiaPage();
        $ringkasan = collect($page['props']['ringkasanProgramTes'])->firstWhere('id', $programTes->id);

        $this->assertNotNull($ringkasan);
        $this->assertSame(4, $ringkasan['jumlahSesi']);
        $this->assertSame(1, $ringkasan['jumlahPeserta']);

        $detail = $this->get('/admin/laporan/sesi?program_tes_id='.$programTes->id.'&f_tanggal_mulai=2030-04-01&f_tanggal_selesai=2030-04-01')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(4, $detail['props']['sesiUjian']['total']);
    }

    public function test_role_dengan_permission_daftar_saja_tidak_dapat_mengekspor_laporan_sesi(): void
    {
        $role = Role::create(['name' => 'laporan-sesi-baca', 'guard_name' => 'web']);
        $role->syncPermissions(['admin.laporan.sesi']);
        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole($role);

        $this->actingAs($pengguna)
            ->get('/admin/laporan/sesi')
            ->assertOk();

        $this->actingAs($pengguna)
            ->get('/admin/laporan/sesi/ekspor')
            ->assertForbidden();
    }

    public function test_laporan_sesi_memfilter_pelaksanaan_dengan_prefix_f(): void
    {
        $this->masukSebagai('admin');
        $sesi = $this->buatSesi(StatusSesi::SUBMITTED, '2030-01-10 10:00:00');

        $programTesId = $sesi->ujian->program_tes_id;

        $page = $this->get('/admin/laporan/sesi?program_tes_id='.$programTesId.'&f_pelaksanaan=online')
            ->assertOk()
            ->inertiaPage();

        $this->assertTrue(collect($page['props']['sesiUjian']['data'])->contains(
            fn (array $row): bool => $row['id'] === $sesi->id,
        ));

        $this->get('/admin/laporan/sesi?program_tes_id='.$programTesId.'&f_pelaksanaan=offline')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('sesiUjian.data', 0));
    }

    public function test_laporan_sesi_memfilter_periode_ujian(): void
    {
        $this->masukSebagai('admin');
        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Laporan Sesi',
            'tanggal_mulai' => '2030-02-01',
            'tanggal_selesai' => '2030-02-02',
            'aktif' => true,
        ]);
        $slot = SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => '2030-02-01',
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $sesi = SesiUjian::create([
            'slot_ujian_id' => $slot->id,
            'ujian_id' => $ujian->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => now(),
            'skor_total' => 80,
            'skor_total_maksimum' => 100,
        ]);

        $page = $this->get('/admin/laporan/sesi?program_tes_id='.$ujian->program_tes_id.'&f_periode_ujian_id='.$periode->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $page['props']['sesiUjian']['total']);
        $this->assertSame($sesi->id, $page['props']['sesiUjian']['data'][0]['id']);
    }

    public function test_laporan_sesi_tidak_mengirim_snapshot_sesi_dan_field_pengguna_berlebih(): void
    {
        $this->masukSebagai('admin');
        $sesi = $this->buatSesi(StatusSesi::SUBMITTED, '2030-03-01 10:00:00');
        $sesi->update([
            'snapshot_identitas' => ['nama' => 'Snapshot'],
            'snapshot_penilaian' => ['aturan' => []],
        ]);
        $sesi->pengguna->update([
            'google_id' => 'google-rahasia',
            'nomor_telepon' => '08123456789',
        ]);

        $page = $this->get('/admin/laporan/sesi?program_tes_id='.$sesi->ujian->program_tes_id)->assertOk()->inertiaPage();
        $row = collect($page['props']['sesiUjian']['data'])->firstWhere('id', $sesi->id);

        $this->assertNotNull($row);
        $this->assertArrayNotHasKey('snapshot_identitas', $row);
        $this->assertArrayNotHasKey('snapshot_penilaian', $row);
        $this->assertArrayNotHasKey('google_id', $row['pengguna']);
        $this->assertArrayNotHasKey('nomor_telepon', $row['pengguna']);
    }

    public function test_laporan_sesi_memfilter_tanggal_dan_status(): void
    {
        $this->masukSebagai('admin');

        $this->buatSesi(StatusSesi::SUBMITTED, '2030-01-05 10:00:00');
        $this->buatSesi(StatusSesi::TERMINATED, '2030-01-06 10:00:00');

        $programTesId = ProgramTes::where('nama', 'EPT')->firstOrFail()->id;

        $page = $this->get('/admin/laporan/sesi?program_tes_id='.$programTesId.'&f_tanggal_mulai=2030-01-01&f_tanggal_selesai=2030-01-31&f_status=submitted')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(1, $page['props']['sesiUjian']['total']);
        $this->assertSame('submitted', $page['props']['sesiUjian']['data'][0]['status']);
    }

    public function test_filter_laporan_menyertakan_program_dan_ujian_nonaktif(): void
    {
        $this->masukSebagai('admin');

        $programTesNonaktif = ProgramTes::create([
            'kode' => '098',
            'nama' => 'Program Laporan Nonaktif',
            'batas_pelanggaran' => 3,
            'aktif' => false,
        ]);
        $ujianNonaktif = Ujian::create([
            'program_tes_id' => $programTesNonaktif->id,
            'judul' => 'Ujian Laporan Nonaktif',
            'mode' => 'tryout',
            'durasi_menit' => 60,
            'aktif' => false,
        ]);

        $page = $this->get('/admin/laporan/sesi')
            ->assertOk()
            ->inertiaPage();

        $this->assertTrue(collect($page['props']['programTes'])
            ->contains(fn (array $program): bool => $program['value'] === $programTesNonaktif->id));
        $this->assertTrue(collect($page['props']['ujian'])
            ->contains(fn (array $ujian): bool => $ujian['value'] === $ujianNonaktif->id));
    }

    public function test_admin_dapat_mengekspor_laporan_sesi_excel(): void
    {
        Excel::fake();
        $this->travelTo(Carbon::parse('2026-12-02 10:00:00'));
        $this->masukSebagai('admin');

        $this->buatSesi(StatusSesi::SUBMITTED, '2030-01-05 10:00:00');

        $this->get('/admin/laporan/sesi/ekspor?f_tanggal_mulai=2030-01-01&f_tanggal_selesai=2030-01-31')
            ->assertOk();

        Excel::assertDownloaded('laporan-sesi-20261202-100000.xlsx');
    }

    public function test_admin_dapat_mengambil_data_cetak_laporan_sesi(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $sesiSelesai = $this->buatSesi(StatusSesi::SUBMITTED, '2034-01-10 09:00:00');
        $sesiBerlangsung = $this->buatSesi(StatusSesi::IN_PROGRESS, '2034-01-10 09:05:00');
        $sesiSelesai->update(['jumlah_pelanggaran' => 3]);
        $sesiBerlangsung->update(['jumlah_pelanggaran' => 1]);

        $response = $this->getJson('/admin/laporan/sesi/cetak?program_tes_id='.$programTes->id.'&f_tanggal_mulai=2034-01-10&f_tanggal_selesai=2034-01-10')
            ->assertOk()
            ->assertJsonPath('kosong', false)
            ->assertJsonPath('meta.jumlah_peserta', 1)
            ->assertJsonPath('metadata.program_tes', 'EPT')
            ->assertJsonPath('metadata.jumlah_sesi', 2)
            ->assertJsonPath('ringkasan.jumlah_sesi', 2)
            ->assertJsonPath('ringkasan.jumlah_peserta', 1)
            ->assertJsonPath('ringkasan.total_pelanggaran', 4)
            ->assertJsonPath('ringkasan.rata_rata_pelanggaran', 2);

        $data = $response->json();

        $this->assertCount(2, $data['rows']);
        $this->assertSame(
            ['in_progress', 'submitted'],
            collect($data['rows'])->pluck('status')->sort()->values()->all(),
        );
        $this->assertArrayHasKey('institusi', $data);
        $this->assertArrayHasKey('status_label', $data['rows'][0]);
    }

    public function test_data_cetak_laporan_sesi_kosong_tidak_menghasilkan_statistik_fiktif(): void
    {
        $this->masukSebagai('admin');

        $this->getJson('/admin/laporan/sesi/cetak?f_tanggal_mulai=2099-01-01&f_tanggal_selesai=2099-01-01')
            ->assertOk()
            ->assertJsonPath('kosong', true)
            ->assertJsonPath('meta.jumlah_peserta', 0)
            ->assertJsonPath('rows', [])
            ->assertJsonPath('ringkasan.jumlah_sesi', 0)
            ->assertJsonPath('ringkasan.rata_rata_pelanggaran', null);
    }

    public function test_peserta_tidak_dapat_mengakses_data_cetak_laporan_sesi(): void
    {
        $this->masukSebagai('peserta');

        $this->getJson('/admin/laporan/sesi/cetak')->assertForbidden();
    }

    public function test_peserta_tidak_dapat_mengekspor_laporan_sesi(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/laporan/sesi/ekspor')->assertForbidden();
    }
}
