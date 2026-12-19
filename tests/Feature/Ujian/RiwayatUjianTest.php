<?php

namespace Tests\Feature\Ujian;

use App\Enums\ModeUjian;
use App\Enums\StatusSesi;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RiwayatUjianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function peserta(): Pengguna
    {
        return Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
    }

    private function buatUjian(string $judul, ModeUjian $mode): Ujian
    {
        return Ujian::create([
            'program_tes_id' => ProgramTes::where('nama', 'EPT')->firstOrFail()->id,
            'judul' => $judul,
            'mode' => $mode->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
    }

    private function buatSesiResmi(Pengguna $pengguna, Ujian $ujian, StatusSesi $status): SesiUjian
    {
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode '.$ujian->judul,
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

        return SesiUjian::create([
            'slot_ujian_id' => $slot->id,
            'ujian_id' => $ujian->id,
            'pengguna_id' => $pengguna->id,
            'status' => $status,
            'diserahkan_pada' => $status === StatusSesi::SUBMITTED ? now() : null,
            'dihentikan_pada' => $status === StatusSesi::TERMINATED ? now() : null,
            'skor_total' => 500.0,
            'skor_total_maksimum' => 677.0,
            'lulus' => true,
            'tingkat_cefr' => 'B2',
            'label_tingkat' => 'Upper Intermediate',
        ]);
    }

    private function buatSesiTryout(Pengguna $pengguna, Ujian $ujian, StatusSesi $status): SesiUjian
    {
        return SesiUjian::create([
            'slot_ujian_id' => null,
            'ujian_id' => $ujian->id,
            'pengguna_id' => $pengguna->id,
            'status' => $status,
            'diserahkan_pada' => $status === StatusSesi::SUBMITTED ? now() : null,
            'skor_total' => 480.0,
            'skor_total_maksimum' => 677.0,
            'lulus' => true,
            'tingkat_cefr' => 'B1',
            'label_tingkat' => 'Intermediate',
        ]);
    }

    public function test_route_dan_permission_riwayat_hasil_tersedia_untuk_peserta(): void
    {
        $peserta = $this->peserta();

        $this->assertTrue(Route::has('ujian.riwayat'));
        $this->assertTrue(Route::has('ujian.hasil'));
        $this->assertDatabaseHas('permissions', [
            'route_name' => 'ujian.riwayat',
        ]);
        $this->assertDatabaseHas('permissions', [
            'route_name' => 'ujian.hasil',
        ]);
        $this->assertTrue(
            $peserta->getAllPermissions()->pluck('name')->contains('ujian.riwayat'),
        );
        $this->assertTrue(
            $peserta->getAllPermissions()->pluck('name')->contains('ujian.hasil'),
        );
    }

    public function test_tab_resmi_hanya_menampilkan_sesi_ujian_resmi_yang_selesai(): void
    {
        $peserta = $this->peserta();
        $ujianResmi = $this->buatUjian('Ujian Resmi Riwayat', ModeUjian::OFFICIAL);
        $ujianTryout = $this->buatUjian('Tryout Riwayat', ModeUjian::TRYOUT);

        $sesiSelesai = $this->buatSesiResmi($peserta, $ujianResmi, StatusSesi::SUBMITTED);
        $this->buatSesiResmi($peserta, $ujianResmi, StatusSesi::IN_PROGRESS);
        $this->buatSesiTryout($peserta, $ujianTryout, StatusSesi::SUBMITTED);

        $this->actingAs($peserta);

        $page = $this->get(route('ujian.riwayat'))->assertOk()->inertiaPage();
        $ids = collect($page['props']['sesiUjian']['data'])->pluck('id')->all();

        $this->assertSame([$sesiSelesai->id], $ids);
        $this->assertSame('resmi', $page['props']['filters']['tab']);
    }

    public function test_tab_tryout_hanya_menampilkan_sesi_tryout_yang_selesai(): void
    {
        $peserta = $this->peserta();
        $ujianResmi = $this->buatUjian('Ujian Resmi Riwayat', ModeUjian::OFFICIAL);
        $ujianTryout = $this->buatUjian('Tryout Riwayat', ModeUjian::TRYOUT);

        $this->buatSesiResmi($peserta, $ujianResmi, StatusSesi::SUBMITTED);
        $sesiTryoutSelesai = $this->buatSesiTryout($peserta, $ujianTryout, StatusSesi::SUBMITTED);
        $sesiTryoutSelesaiWaktu = $this->buatSesiTryout($peserta, $ujianTryout, StatusSesi::SUBMITTED);
        $sesiTryoutKeluar = $this->buatSesiTryout($peserta, $ujianTryout, StatusSesi::TERMINATED);
        $sesiTryoutKeluar->update(['alasan_penghentian' => 'Peserta keluar dari tryout.']);
        $this->buatSesiTryout($peserta, $ujianTryout, StatusSesi::IN_PROGRESS);

        $this->actingAs($peserta);

        $page = $this->get(route('ujian.riwayat', ['tab' => 'tryout']))->assertOk()->inertiaPage();
        $ids = collect($page['props']['sesiUjian']['data'])->pluck('id')->all();

        $this->assertEqualsCanonicalizing(
            [$sesiTryoutSelesai->id, $sesiTryoutSelesaiWaktu->id],
            $ids,
        );
        $this->assertNotContains($sesiTryoutKeluar->id, $ids);
        $this->assertSame('tryout', $page['props']['filters']['tab']);
    }

    public function test_tryout_yang_keluar_tidak_tampil_di_riwayat_tryout(): void
    {
        $peserta = $this->peserta();
        $ujianTryout = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        $this->actingAs($peserta);

        $this->post('/ujian/tryout/'.$ujianTryout->id.'/mulai')->assertRedirect();

        $sesi = SesiUjian::where('ujian_id', $ujianTryout->id)
            ->where('pengguna_id', $peserta->id)
            ->where('status', StatusSesi::IN_PROGRESS)
            ->firstOrFail();

        $this->post('/ujian/sesi/'.$sesi->id.'/keluar')
            ->assertRedirect(route('ujian.tersedia'));

        $this->assertSame(StatusSesi::TERMINATED, $sesi->fresh()->status);
        $this->assertSame('Peserta keluar dari tryout.', $sesi->fresh()->alasan_penghentian);

        $page = $this->get(route('ujian.riwayat', ['tab' => 'tryout']))->assertOk()->inertiaPage();
        $ids = collect($page['props']['sesiUjian']['data'])->pluck('id')->all();

        $this->assertNotContains($sesi->id, $ids);
    }

    public function test_riwayat_hanya_menampilkan_sesi_milik_pengguna_yang_login(): void
    {
        $peserta = $this->peserta();
        $pesertaLain = Pengguna::where('email', 'demo-peserta@ept.test')->firstOrFail();
        $ujianResmi = $this->buatUjian('Ujian Resmi Riwayat', ModeUjian::OFFICIAL);

        $milikSendiri = $this->buatSesiResmi($peserta, $ujianResmi, StatusSesi::SUBMITTED);
        $this->buatSesiResmi($pesertaLain, $ujianResmi, StatusSesi::SUBMITTED);

        $this->actingAs($peserta);

        $page = $this->get(route('ujian.riwayat'))->assertOk()->inertiaPage();
        $ids = collect($page['props']['sesiUjian']['data'])->pluck('id')->all();

        $this->assertSame([$milikSendiri->id], $ids);
    }

    public function test_riwayat_diurutkan_berdasarkan_waktu_selesai(): void
    {
        $peserta = $this->peserta();
        $ujianResmi = $this->buatUjian('Ujian Urut Riwayat', ModeUjian::OFFICIAL);

        $sesiSelesaiLebihDulu = $this->buatSesiResmi($peserta, $ujianResmi, StatusSesi::SUBMITTED);
        $sesiSelesaiTerakhir = $this->buatSesiResmi($peserta, $ujianResmi, StatusSesi::SUBMITTED);

        DB::table('sesi_ujian')->where('id', $sesiSelesaiLebihDulu->id)->update([
            'created_at' => '2026-02-01 08:00:00',
            'diserahkan_pada' => '2026-03-01 10:00:00',
        ]);
        DB::table('sesi_ujian')->where('id', $sesiSelesaiTerakhir->id)->update([
            'created_at' => '2026-01-01 08:00:00',
            'diserahkan_pada' => '2026-04-01 10:00:00',
        ]);

        $this->actingAs($peserta);

        $page = $this->get(route('ujian.riwayat'))->assertOk()->inertiaPage();
        $ids = collect($page['props']['sesiUjian']['data'])->pluck('id')->all();

        $this->assertSame(
            [$sesiSelesaiTerakhir->id, $sesiSelesaiLebihDulu->id],
            $ids,
        );
    }

    public function test_riwayat_dapat_dicari_berdasarkan_judul_ujian(): void
    {
        $peserta = $this->peserta();
        $ujianAlpha = $this->buatUjian('Ujian Alpha Riwayat', ModeUjian::OFFICIAL);
        $ujianBeta = $this->buatUjian('Ujian Beta Riwayat', ModeUjian::OFFICIAL);

        $sesiAlpha = $this->buatSesiResmi($peserta, $ujianAlpha, StatusSesi::SUBMITTED);
        $this->buatSesiResmi($peserta, $ujianBeta, StatusSesi::SUBMITTED);

        $this->actingAs($peserta);

        $page = $this->get(route('ujian.riwayat', ['q' => 'Alpha']))->assertOk()->inertiaPage();
        $ids = collect($page['props']['sesiUjian']['data'])->pluck('id')->all();

        $this->assertSame([$sesiAlpha->id], $ids);
    }

    public function test_riwayat_mendukung_per_page(): void
    {
        $peserta = $this->peserta();
        $ujianResmi = $this->buatUjian('Ujian Pagination Riwayat', ModeUjian::OFFICIAL);

        foreach (range(1, 12) as $index) {
            $this->buatSesiResmi($peserta, $ujianResmi, StatusSesi::SUBMITTED);
        }

        $this->actingAs($peserta);

        $page = $this->get(route('ujian.riwayat', ['per_page' => 10]))->assertOk()->inertiaPage();

        $this->assertCount(10, $page['props']['sesiUjian']['data']);
        $this->assertSame(12, $page['props']['sesiUjian']['total']);
        $this->assertSame(10, $page['props']['sesiUjian']['per_page']);
    }

    public function test_riwayat_membawa_status_tinjauan_dan_keterangan(): void
    {
        $peserta = $this->peserta();
        $ujianResmi = $this->buatUjian('Ujian Tinjauan Riwayat', ModeUjian::OFFICIAL);
        $sesi = $this->buatSesiResmi($peserta, $ujianResmi, StatusSesi::SUBMITTED);

        $sesi->update([
            'status_tinjauan' => 'tidak_sah',
            'catatan_tinjauan' => 'Hasil dibatalkan oleh pengawas.',
            'alasan_penghentian' => 'Pelanggaran berat.',
        ]);

        $this->actingAs($peserta);

        $page = $this->get(route('ujian.riwayat'))->assertOk()->inertiaPage();
        $data = collect($page['props']['sesiUjian']['data'])->firstWhere('id', $sesi->id);

        $this->assertSame('tidak_sah', $data['status_tinjauan']);
        $this->assertSame('Hasil dibatalkan oleh pengawas.', $data['catatan_tinjauan']);
        $this->assertSame('Pelanggaran berat.', $data['alasan_penghentian']);
    }

    public function test_peserta_dapat_melihat_rekap_hasil_tanpa_review(): void
    {
        $peserta = $this->peserta();
        $ujianResmi = $this->buatUjian('Ujian Rekap Peserta', ModeUjian::OFFICIAL);
        $sesi = $this->buatSesiResmi($peserta, $ujianResmi, StatusSesi::SUBMITTED);

        $this->actingAs($peserta)
            ->get(route('ujian.hasil', $sesi->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ujian/Hasil/index')
                ->where('sesi.id', $sesi->id)
                ->where('ujian.judul', 'Ujian Rekap Peserta')
                ->where('skor.total', 500)
                ->where('backUrl', route('ujian.riwayat'))
                ->missing('review'));
    }

    public function test_peserta_tidak_dapat_melihat_hasil_sesi_milik_pengguna_lain(): void
    {
        $peserta = $this->peserta();
        $pesertaLain = Pengguna::where('email', 'demo-peserta@ept.test')->firstOrFail();
        $ujianResmi = $this->buatUjian('Ujian Rekap Peserta Lain', ModeUjian::OFFICIAL);
        $sesiLain = $this->buatSesiResmi($pesertaLain, $ujianResmi, StatusSesi::SUBMITTED);

        $this->actingAs($peserta)
            ->get(route('ujian.hasil', $sesiLain->id))
            ->assertNotFound();
    }

    public function test_peserta_diarahkan_dari_hasil_yang_tidak_sah_atau_belum_selesai(): void
    {
        $peserta = $this->peserta();
        $ujianResmi = $this->buatUjian('Ujian Rekap Tidak Sah', ModeUjian::OFFICIAL);

        $sesiTidakSah = $this->buatSesiResmi($peserta, $ujianResmi, StatusSesi::SUBMITTED);
        $sesiTidakSah->update(['status_tinjauan' => 'tidak_sah']);

        $this->actingAs($peserta)
            ->get(route('ujian.hasil', $sesiTidakSah->id))
            ->assertRedirect(route('ujian.riwayat'))
            ->assertSessionHas('error', 'Hasil ujian ini dinyatakan tidak sah.');

        $sesiBelumSelesai = $this->buatSesiResmi($peserta, $ujianResmi, StatusSesi::IN_PROGRESS);

        $this->actingAs($peserta)
            ->get(route('ujian.hasil', $sesiBelumSelesai->id))
            ->assertRedirect(route('ujian.riwayat'))
            ->assertSessionHas('error', 'Hasil ujian belum tersedia.');
    }

    public function test_dasbor_peserta_tidak_memuat_riwayat_sesi_terbaru(): void
    {
        $peserta = $this->peserta();

        SesiUjian::create([
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => now(),
            'skor_total' => 500,
            'skor_total_maksimum' => 677,
            'lulus' => true,
        ]);

        $page = $this->actingAs($peserta)
            ->get('/dasbor')
            ->assertOk()
            ->inertiaPage();

        $this->assertArrayNotHasKey('sesiTerbaru', $page['props']);
    }
}
