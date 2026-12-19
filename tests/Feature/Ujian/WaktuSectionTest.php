<?php

namespace Tests\Feature\Ujian;

use App\Enums\ModeUjian;
use App\Enums\StatusSesi;
use App\Enums\TipeNotifikasi;
use App\Models\BankSoal;
use App\Models\Notifikasi;
use App\Models\PartUjian;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\SesiPartUjian;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Soal;
use App\Models\Ujian;
use App\Modules\Keamanan\Actions\CatatPelanggaran;
use App\Modules\PelaksanaanUjian\Actions\SerahkanUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WaktuSectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        Carbon::setTestNow(Carbon::parse('2026-11-24 08:00:00'));

        SesiUjian::where('pengguna_id', Pengguna::where('email', 'peserta@ept.test')->value('id'))
            ->where('status', StatusSesi::IN_PROGRESS->value)
            ->delete();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_mulai_sesi_membuat_timing_section_pertama(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $timing = SesiPartUjian::where('sesi_ujian_id', $sesi->id)->firstOrFail();

        $this->assertSame($data['part1']->id, $timing->part_ujian_id);
        $this->assertSame(45, $timing->durasi_menit);
        $this->assertNull($timing->selesai_pada);
        $this->assertTrue($sesi->dimulai_pada->equalTo($timing->dimulai_pada));
    }

    public function test_halaman_kerja_mengirim_sisa_waktu_section_dan_total(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $page = $this->get('/ujian/sesi/'.$sesi->id)
            ->assertOk()
            ->inertiaPage();

        $waktu = $page['props']['waktu'];

        $this->assertSame($data['part1']->id, $waktu['section']['part_ujian_id']);
        $this->assertSame(45 * 60, $waktu['section']['sisa_detik']);
        $this->assertSame(120 * 60, $waktu['total']['sisa_detik']);
        $this->assertSame(2, $waktu['section']['jumlah']);
        $this->assertFalse($waktu['section']['terakhir']);
    }

    public function test_halaman_kerja_hanya_mengirim_soal_section_aktif_dan_ringkasan_total(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $page = $this->get('/ujian/sesi/'.$sesi->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(
            [$data['soal1']->id],
            collect($page['props']['soalBank'])->pluck('id')->all(),
        );
        $this->assertSame(
            [1],
            collect($page['props']['soalBank'])
                ->pluck('nomor_global')
                ->map(fn (mixed $nomor): int => (int) $nomor)
                ->all(),
        );
        $this->assertArrayHasKey(
            'petunjuk_pengerjaan',
            $page['props']['soalBank'][0]['section'],
        );
        $this->assertSame(2, $page['props']['ringkasanSoal']['total']);
        $this->assertSame(0, $page['props']['ringkasanSoal']['terjawab']);

        $this->postJson('/ujian/sesi/'.$sesi->id.'/jawaban', [
            'soal_id' => $data['soal1']->id,
            'teks_jawaban' => 'A',
        ])->assertOk();

        $this->postJson('/ujian/sesi/'.$sesi->id.'/selesaikan-section', [
            'part_ujian_id' => $data['part1']->id,
        ])->assertOk();

        $page = $this->get('/ujian/sesi/'.$sesi->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(
            [$data['soal2']->id],
            collect($page['props']['soalBank'])->pluck('id')->all(),
        );
        $this->assertSame(
            [2],
            collect($page['props']['soalBank'])
                ->pluck('nomor_global')
                ->map(fn (mixed $nomor): int => (int) $nomor)
                ->all(),
        );
        $this->assertSame(2, $page['props']['ringkasanSoal']['total']);
        $this->assertSame(1, $page['props']['ringkasanSoal']['terjawab']);
    }

    public function test_nomor_global_soal_berlanjut_antar_section(): void
    {
        $pengguna = $this->masukSebagaiPeserta();
        $data = $this->buatUjianUji();
        $bankSoal = BankSoal::findOrFail($data['part1']->bank_soal_id);
        $sectionListening = Section::findOrFail($data['part1']->section_id);
        $soalTambahan = $this->buatSoal($bankSoal, $sectionListening, 'Soal Listening Tambahan', 2);

        $data['part1']->soalPartUjian()->create([
            'soal_id' => $soalTambahan->id,
            'urutan' => 2,
        ]);
        $data['part1']->update(['jumlah_soal' => 2]);

        $this->post('/ujian/tryout/'.$data['ujian']->id.'/mulai')->assertRedirect();

        $sesi = SesiUjian::where('ujian_id', $data['ujian']->id)
            ->where('pengguna_id', $pengguna->id)
            ->latest('created_at')
            ->firstOrFail();

        $halamanPertama = $this->get('/ujian/sesi/'.$sesi->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(
            [1, 2],
            collect($halamanPertama['props']['soalBank'])
                ->pluck('nomor_global')
                ->map(fn (mixed $nomor): int => (int) $nomor)
                ->all(),
        );

        foreach (collect($halamanPertama['props']['soalBank'])->pluck('id') as $soalId) {
            $this->postJson('/ujian/sesi/'.$sesi->id.'/jawaban', [
                'soal_id' => $soalId,
                'teks_jawaban' => 'A',
            ])->assertOk();
        }

        $this->postJson('/ujian/sesi/'.$sesi->id.'/selesaikan-section', [
            'part_ujian_id' => $data['part1']->id,
        ])->assertOk();

        $halamanKedua = $this->get('/ujian/sesi/'.$sesi->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(
            [3],
            collect($halamanKedua['props']['soalBank'])
                ->pluck('nomor_global')
                ->map(fn (mixed $nomor): int => (int) $nomor)
                ->all(),
        );
    }

    public function test_urutan_soal_sesi_mengikuti_urutan_soal_pada_ujian(): void
    {
        $pengguna = $this->masukSebagaiPeserta();
        $data = $this->buatUjianUji();

        $soalPertama = $data['soal1'];
        $soalPertama->update(['urutan' => 3]);

        $soalKedua = Soal::create([
            'bank_soal_id' => $data['part1']->bank_soal_id,
            'section_id' => $data['part1']->section_id,
            'teks_soal' => 'Soal kedua urutan ujian',
            'pilihan_a' => 'Pilihan A',
            'pilihan_b' => 'Pilihan B',
            'pilihan_c' => 'Pilihan C',
            'pilihan_d' => 'Pilihan D',
            'kunci_jawaban' => 'A',
            'urutan' => 1,
        ]);
        $soalKetiga = Soal::create([
            'bank_soal_id' => $data['part1']->bank_soal_id,
            'section_id' => $data['part1']->section_id,
            'teks_soal' => 'Soal ketiga urutan ujian',
            'pilihan_a' => 'Pilihan A',
            'pilihan_b' => 'Pilihan B',
            'pilihan_c' => 'Pilihan C',
            'pilihan_d' => 'Pilihan D',
            'kunci_jawaban' => 'A',
            'urutan' => 2,
        ]);

        $data['part1']->soalPartUjian()->create(['soal_id' => $soalKedua->id, 'urutan' => 2]);
        $data['part1']->soalPartUjian()->create(['soal_id' => $soalKetiga->id, 'urutan' => 3]);

        $this->post('/ujian/tryout/'.$data['ujian']->id.'/mulai')->assertRedirect();

        $sesi = SesiUjian::where('ujian_id', $data['ujian']->id)
            ->where('pengguna_id', $pengguna->id)
            ->latest('created_at')
            ->firstOrFail();

        $page = $this->get('/ujian/sesi/'.$sesi->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(
            [$soalPertama->id, $soalKedua->id, $soalKetiga->id],
            collect($page['props']['soalBank'])->pluck('id')->all(),
        );
        $this->assertSame(
            [1, 2, 3],
            collect($page['props']['soalBank'])
                ->pluck('urutan')
                ->map(fn (mixed $urutan): int => (int) $urutan)
                ->all(),
        );
        $this->assertSame(
            [1, 2, 3],
            collect($page['props']['soalBank'])
                ->pluck('nomor_global')
                ->map(fn (mixed $nomor): int => (int) $nomor)
                ->all(),
        );
    }

    public function test_catat_pelanggaran_mengembalikan_strike_dan_batas_sesi(): void
    {
        [$sesi] = $this->mulaiSesi();

        $this->postJson('/ujian/sesi/'.$sesi->id.'/catat-pelanggaran', [
            'jenis' => 'tab_switch',
        ])
            ->assertOk()
            ->assertJsonPath('jumlah_pelanggaran', 1)
            ->assertJsonPath('batas_pelanggaran', 3)
            ->assertJsonPath('sesi_aktif', true);

        $this->postJson('/ujian/sesi/'.$sesi->id.'/catat-pelanggaran', [
            'jenis' => 'tab_switch',
        ])
            ->assertOk()
            ->assertJsonPath('jumlah_pelanggaran', 1);

        Carbon::setTestNow(now()->addSeconds(6));

        $this->postJson('/ujian/sesi/'.$sesi->id.'/catat-pelanggaran', [
            'jenis' => 'tab_switch',
        ])
            ->assertOk()
            ->assertJsonPath('jumlah_pelanggaran', 2);
    }

    public function test_catat_pelanggaran_menandai_sesi_saat_batas_terlampaui(): void
    {
        $sesi = $this->buatSesiResmi(1);
        $aksi = app(CatatPelanggaran::class);

        $hasilPertama = $aksi->execute($sesi->id, 'tab_switch');
        $this->assertSame(1, $hasilPertama->jumlahPelanggaran);
        $this->assertTrue($hasilPertama->sesiAktif);
        $this->assertFalse($hasilPertama->batasDilewati);
        $this->assertFalse($hasilPertama->ditandai);

        Carbon::setTestNow(now()->addSeconds(6));

        $hasilKedua = $aksi->execute($sesi->id, 'tab_switch');
        $this->assertSame(2, $hasilKedua->jumlahPelanggaran);
        $this->assertTrue($hasilKedua->sesiAktif);
        $this->assertTrue($hasilKedua->batasDilewati);
        $this->assertTrue($hasilKedua->ditandai);

        $sesi->refresh();

        $this->assertSame(StatusSesi::IN_PROGRESS, $sesi->status);
        $this->assertTrue($sesi->ditandai);
        $this->assertSame('Pelanggaran melebihi batas 1 strike.', $sesi->alasan_penandaan);
    }

    public function test_pelanggaran_melebihi_batas_mengirim_notifikasi_ke_pengawas(): void
    {
        $sesi = $this->buatSesiResmi(1);

        $admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();
        $superadmin = Pengguna::where('email', 'superadmin@ept.test')->firstOrFail();
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        $aksi = app(CatatPelanggaran::class);
        $aksi->execute($sesi->id, 'tab_switch');

        Carbon::setTestNow(now()->addSeconds(6));

        $aksi->execute($sesi->id, 'tab_switch');

        $kunci = 'pelanggaran-melebihi-batas:'.$sesi->id;

        $this->assertDatabaseHas('notifikasi', [
            'pengguna_id' => $admin->id,
            'tipe' => TipeNotifikasi::PELANGGARAN_MELEBIHI_BATAS->value,
            'kunci' => $kunci,
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'pengguna_id' => $superadmin->id,
            'tipe' => TipeNotifikasi::PELANGGARAN_MELEBIHI_BATAS->value,
            'kunci' => $kunci,
        ]);
        $this->assertDatabaseMissing('notifikasi', [
            'pengguna_id' => $peserta->id,
            'tipe' => TipeNotifikasi::PELANGGARAN_MELEBIHI_BATAS->value,
        ]);

        Carbon::setTestNow(now()->addSeconds(6));

        $aksi->execute($sesi->id, 'tab_switch');

        $this->assertSame(
            1,
            Notifikasi::query()
                ->where('pengguna_id', $admin->id)
                ->where('kunci', $kunci)
                ->count(),
        );
    }

    public function test_pelanggaran_tryout_tidak_menandai_atau_mengirim_notifikasi_pengawas(): void
    {
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $ujianTryout = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        $sesi = SesiUjian::create([
            'slot_ujian_id' => null,
            'ujian_id' => $ujianTryout->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::IN_PROGRESS,
            'dimulai_pada' => now(),
            'batas_pelanggaran' => 1,
            'jumlah_pelanggaran' => 0,
            'ditandai' => false,
        ]);

        $aksi = app(CatatPelanggaran::class);

        $hasilPertama = $aksi->execute($sesi->id, 'tab_switch');
        $hasilKedua = $aksi->execute($sesi->id, 'fullscreen_exit');

        $this->assertFalse($hasilPertama->batasDilewati);
        $this->assertTrue($hasilKedua->batasDilewati);
        $this->assertFalse($hasilKedua->ditandai);

        $sesi->refresh();

        $this->assertSame(StatusSesi::IN_PROGRESS, $sesi->status);
        $this->assertFalse($sesi->ditandai);
        $this->assertSame(2, $sesi->catatanPelanggaran()->count());
        $this->assertSame(
            0,
            Notifikasi::query()
                ->where('tipe', TipeNotifikasi::PELANGGARAN_MELEBIHI_BATAS->value)
                ->count(),
        );
    }

    public function test_pelanggaran_copy_paste_menambah_dua_strike(): void
    {
        $sesi = $this->buatSesiResmi(3);

        $hasil = app(CatatPelanggaran::class)->execute($sesi->id, 'copy_paste');

        $this->assertSame(2, $hasil->jumlahPelanggaran);
        $this->assertFalse($hasil->batasDilewati);
        $this->assertFalse($hasil->ditandai);

        $sesi->refresh();

        $this->assertSame(2, $sesi->jumlah_pelanggaran);
        $this->assertFalse($sesi->ditandai);
    }

    public function test_pelanggaran_refresh_dan_browser_shortcut_diterima(): void
    {
        $sesi = $this->buatSesiResmi(3);

        $refresh = app(CatatPelanggaran::class)->execute($sesi->id, 'refresh');
        $shortcut = app(CatatPelanggaran::class)->execute($sesi->id, 'browser_shortcut');

        $this->assertSame(1, $refresh->jumlahPelanggaran);
        $this->assertSame(2, $shortcut->jumlahPelanggaran);

        $this->assertDatabaseHas('catatan_pelanggaran', [
            'sesi_ujian_id' => $sesi->id,
            'jenis' => 'refresh',
            'tingkat' => 'minor',
        ]);
        $this->assertDatabaseHas('catatan_pelanggaran', [
            'sesi_ujian_id' => $sesi->id,
            'jenis' => 'browser_shortcut',
            'tingkat' => 'minor',
        ]);
    }

    public function test_serahkan_menolak_sesi_yang_sudah_dihentikan(): void
    {
        [$sesi] = $this->mulaiSesi();

        $sesi->update(['status' => StatusSesi::TERMINATED]);

        $this->expectException(\RuntimeException::class);

        app(SerahkanUjian::class)->execute($sesi->id);
    }

    public function test_heartbeat_mengembalikan_409_json_untuk_sesi_tidak_aktif(): void
    {
        [$sesi] = $this->mulaiSesi();

        $sesi->update([
            'status' => StatusSesi::TERMINATED,
            'alasan_penghentian' => 'Pelanggaran berat.',
        ]);

        $this->postJson('/ujian/sesi/'.$sesi->id.'/keaktifan')
            ->assertStatus(409)
            ->assertJsonPath('sesi_aktif', false)
            ->assertJsonPath('dihentikan', true)
            ->assertJsonPath('status_sesi', 'terminated')
            ->assertJsonPath('alasan_penghentian', 'Pelanggaran berat.');
    }

    public function test_heartbeat_sesi_submitted_tidak_dianggap_dihentikan(): void
    {
        [$sesi] = $this->mulaiSesi();

        $sesi->update(['status' => StatusSesi::SUBMITTED]);

        $this->postJson('/ujian/sesi/'.$sesi->id.'/keaktifan')
            ->assertStatus(409)
            ->assertJsonPath('sesi_aktif', false)
            ->assertJsonPath('dihentikan', false)
            ->assertJsonPath('status_sesi', 'submitted');
    }

    public function test_halaman_kerja_sesi_dihentikan_diarahkan_ke_dasbor_dengan_alasan(): void
    {
        [$sesi] = $this->mulaiSesi();

        $sesi->update([
            'status' => StatusSesi::TERMINATED,
            'alasan_penghentian' => 'Pelanggaran berat.',
        ]);

        $this->get('/ujian/sesi/'.$sesi->id)
            ->assertRedirect(route('dasbor'))
            ->assertSessionHas('error', 'Sesi ujian dihentikan oleh pengawas. Alasan: Pelanggaran berat.');
    }

    public function test_selesaikan_part_sebelum_waktu_habis_tidak_memindahkan_section(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $response = $this->postJson('/ujian/sesi/'.$sesi->id.'/selesaikan-part')
            ->assertOk();

        $response->assertJsonPath('status', 'lanjut');
        $response->assertJsonPath('part_ujian_aktif_id', $data['part1']->id);
        $this->assertSame(1, SesiPartUjian::where('sesi_ujian_id', $sesi->id)->count());
    }

    public function test_section_timeout_berpindah_ke_section_berikutnya(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        Carbon::setTestNow(now()->addMinutes(46));

        $response = $this->postJson('/ujian/sesi/'.$sesi->id.'/keaktifan')
            ->assertOk();

        $response->assertJsonPath('status', 'pindah_section');
        $response->assertJsonPath('part_ujian_aktif_id', $data['part2']->id);
        $response->assertJsonPath('sesi_aktif', true);

        $timingPertama = SesiPartUjian::where('sesi_ujian_id', $sesi->id)
            ->where('part_ujian_id', $data['part1']->id)
            ->firstOrFail();
        $timingKedua = SesiPartUjian::where('sesi_ujian_id', $sesi->id)
            ->where('part_ujian_id', $data['part2']->id)
            ->firstOrFail();

        $this->assertNotNull($timingPertama->selesai_pada);
        $this->assertSame('waktu_habis', $timingPertama->alasan_selesai?->value);
        $this->assertSame($data['part2']->id, $timingKedua->part_ujian_id);
        $this->assertSame(
            $sesi->dimulai_pada->copy()->addMinutes(45)->timestamp,
            $timingKedua->dimulai_pada->timestamp,
        );
        $this->assertGreaterThan(0, $response->json('waktu.section.sisa_detik'));
    }

    public function test_selesaikan_section_ditolak_jika_belum_semua_terjawab(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $this->postJson('/ujian/sesi/'.$sesi->id.'/selesaikan-section', [
            'part_ujian_id' => $data['part1']->id,
        ])->assertStatus(422)->assertJsonValidationErrors('section');

        $this->assertSame($data['part1']->id, $sesi->fresh()->part_ujian_aktif_id);
    }

    public function test_selesaikan_section_manual_memindahkan_dan_mencatat_alasan(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $this->postJson('/ujian/sesi/'.$sesi->id.'/jawaban', [
            'soal_id' => $data['soal1']->id,
            'teks_jawaban' => 'A',
        ])->assertOk();

        $response = $this->postJson('/ujian/sesi/'.$sesi->id.'/selesaikan-section', [
            'part_ujian_id' => $data['part1']->id,
        ])->assertOk();

        $response->assertJsonPath('status', 'pindah_section');
        $response->assertJsonPath('part_ujian_aktif_id', $data['part2']->id);

        $timingPertama = SesiPartUjian::where('sesi_ujian_id', $sesi->id)
            ->where('part_ujian_id', $data['part1']->id)
            ->firstOrFail();

        $this->assertSame('manual', $timingPertama->alasan_selesai?->value);
        $this->assertSame($data['part2']->id, $sesi->fresh()->part_ujian_aktif_id);

        $this->postJson('/ujian/sesi/'.$sesi->id.'/jawaban', [
            'soal_id' => $data['soal2']->id,
            'teks_jawaban' => 'B',
        ])->assertOk();

        $response = $this->postJson('/ujian/sesi/'.$sesi->id.'/selesaikan-section', [
            'part_ujian_id' => $data['part2']->id,
        ])->assertOk();

        $response->assertJsonPath('diserahkan', true);
        $response->assertJsonPath('redirect', route('ujian.hasil', $sesi->id));
        $this->assertSame(StatusSesi::SUBMITTED, $sesi->fresh()->status);
    }

    public function test_section_terakhir_habis_waktu_auto_submit_walau_belum_semua_terjawab(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        Carbon::setTestNow(now()->addMinutes(46));
        $this->postJson('/ujian/sesi/'.$sesi->id.'/keaktifan')
            ->assertOk()
            ->assertJsonPath('part_ujian_aktif_id', $data['part2']->id);

        $durasiSectionTerakhir = (int) $data['part2']->fresh()->section->durasi_menit;
        Carbon::setTestNow(now()->addMinutes($durasiSectionTerakhir + 1));

        $response = $this->postJson('/ujian/sesi/'.$sesi->id.'/keaktifan')
            ->assertOk();

        $response->assertJsonPath('status', 'total_habis');
        $response->assertJsonPath('diserahkan', true);
        $response->assertJsonPath('sesi_aktif', false);
        $response->assertJsonPath('redirect', route('ujian.hasil', $sesi->id));

        $this->assertSame(StatusSesi::SUBMITTED, $sesi->fresh()->status);
        $this->assertSame(0, $sesi->jawaban()->count());
    }

    public function test_total_timeout_auto_submit_dan_menilai(): void
    {
        [$sesi] = $this->mulaiSesi();

        Carbon::setTestNow(now()->addMinutes(121));

        $response = $this->postJson('/ujian/sesi/'.$sesi->id.'/keaktifan')
            ->assertOk();

        $response->assertJsonPath('status', 'total_habis');
        $response->assertJsonPath('diserahkan', true);
        $response->assertJsonPath('sesi_aktif', false);

        $sesi->refresh();

        $this->assertSame(StatusSesi::SUBMITTED, $sesi->status);
        $this->assertNotNull($sesi->diserahkan_pada);
        $this->assertNotNull($sesi->skor_total);
        $this->assertSame(
            0,
            SesiPartUjian::where('sesi_ujian_id', $sesi->id)->whereNull('selesai_pada')->count(),
        );
    }

    public function test_command_menyelesaikan_sesi_yang_melewati_durasi(): void
    {
        [$sesi] = $this->mulaiSesi();

        Carbon::setTestNow(now()->addMinutes(121));

        $this->artisan('ujian:selesaikan-kedaluwarsa')
            ->assertExitCode(0);

        $sesi->refresh();

        $this->assertSame(StatusSesi::SUBMITTED, $sesi->status);
        $this->assertNotNull($sesi->diserahkan_pada);
        $this->assertNotNull($sesi->skor_total);
        $this->assertSame(
            0,
            SesiPartUjian::where('sesi_ujian_id', $sesi->id)->whereNull('selesai_pada')->count(),
        );
    }

    public function test_jawaban_dari_section_lain_ditolak(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $this->postJson('/ujian/sesi/'.$sesi->id.'/jawaban', [
            'soal_id' => $data['soal2']->id,
            'teks_jawaban' => 'A',
        ])->assertStatus(422)->assertJsonValidationErrors('soal_id');
    }

    public function test_durasi_section_melebihi_total_ditolak_saat_mulai(): void
    {
        $this->masukSebagaiPeserta();

        $data = $this->buatUjianUji(60);

        $this->post('/ujian/tryout/'.$data['ujian']->id.'/mulai')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('sesi_ujian', [
            'ujian_id' => $data['ujian']->id,
        ]);
    }

    public function test_durasi_ujian_mengikuti_total_durasi_section_saat_dibuat(): void
    {
        $admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();

        $this->post('/admin/ujian', [
            'program_tes_id' => $programTes->id,
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Ujian Total Otomatis',
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
        ])->assertRedirect();

        $ujian = Ujian::where('judul', 'Ujian Total Otomatis')->firstOrFail();

        $this->assertSame(120, $ujian->durasi_menit);
    }

    public function test_durasi_ujian_tetap_mengikuti_section_saat_sudah_memiliki_sesi(): void
    {
        [, $data] = $this->mulaiSesi();

        $this->post('/logout');
        $this->post('/login', [
            'email' => 'admin@ept.test',
            'password' => 'password',
        ]);

        $this->put('/admin/ujian/'.$data['ujian']->id, [
            'program_tes_id' => $data['ujian']->program_tes_id,
            'judul' => $data['ujian']->judul,
            'deskripsi' => null,
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 121,
            'aktif' => true,
        ])->assertRedirect();

        $this->assertSame(120, $data['ujian']->fresh()->durasi_menit);
    }

    private function masukSebagaiPeserta(): Pengguna
    {
        $pengguna = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    /**
     * @return array{ujian: Ujian, part1: PartUjian, part2: PartUjian, soal1: Soal, soal2: Soal}
     */
    private function buatUjianUji(int $durasiMenit = 120): array
    {
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();
        $listening = Section::where('program_tes_id', $programTes->id)->where('nama', 'Listening')->firstOrFail();
        $reading = Section::where('program_tes_id', $programTes->id)->where('nama', 'Reading')->firstOrFail();

        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Waktu Section '.uniqid(),
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => $durasiMenit,
            'aktif' => true,
        ]);

        $part1 = PartUjian::create([
            'ujian_id' => $ujian->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $listening->id,
            'judul' => 'Listening Section',
            'urutan' => 1,
            'jumlah_soal' => 1,
        ]);

        $part2 = PartUjian::create([
            'ujian_id' => $ujian->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $reading->id,
            'judul' => 'Reading Section',
            'urutan' => 2,
            'jumlah_soal' => 1,
        ]);

        $soal1 = $this->buatSoal($bankSoal, $listening, 'Soal Listening Waktu', 1);
        $soal2 = $this->buatSoal($bankSoal, $reading, 'Soal Reading Waktu', 1);

        $part1->soalPartUjian()->create(['soal_id' => $soal1->id, 'urutan' => 1]);
        $part2->soalPartUjian()->create(['soal_id' => $soal2->id, 'urutan' => 1]);

        return [
            'ujian' => $ujian,
            'part1' => $part1,
            'part2' => $part2,
            'soal1' => $soal1,
            'soal2' => $soal2,
        ];
    }

    /**
     * @return array{0: SesiUjian, 1: array{ujian: Ujian, part1: PartUjian, part2: PartUjian, soal1: Soal, soal2: Soal}}
     */
    private function buatSesiResmi(int $batasPelanggaran = 1): SesiUjian
    {
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $programTes = ProgramTes::firstOrFail();

        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Resmi Pelanggaran '.uniqid(),
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Pelanggaran '.uniqid(),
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

        return SesiUjian::create([
            'slot_ujian_id' => $slot->id,
            'ujian_id' => $ujian->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::IN_PROGRESS,
            'dimulai_pada' => now(),
            'batas_pelanggaran' => $batasPelanggaran,
            'jumlah_pelanggaran' => 0,
            'ditandai' => false,
        ]);
    }

    private function mulaiSesi(): array
    {
        $pengguna = $this->masukSebagaiPeserta();
        $data = $this->buatUjianUji();

        $this->post('/ujian/tryout/'.$data['ujian']->id.'/mulai')->assertRedirect();

        $sesi = SesiUjian::where('ujian_id', $data['ujian']->id)
            ->where('pengguna_id', $pengguna->id)
            ->latest('created_at')
            ->firstOrFail();

        return [$sesi, $data];
    }

    private function buatSoal(BankSoal $bankSoal, Section $section, string $teks, int $urutan): Soal
    {
        return Soal::create([
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'teks_soal' => $teks,
            'pilihan_a' => 'Pilihan A',
            'pilihan_b' => 'Pilihan B',
            'pilihan_c' => 'Pilihan C',
            'pilihan_d' => 'Pilihan D',
            'kunci_jawaban' => 'A',
            'urutan' => $urutan,
        ]);
    }
}
