<?php

namespace Tests\Feature\Ujian;

use App\Enums\ModeUjian;
use App\Enums\StatusSesi;
use App\Models\AturanPenilaian;
use App\Models\BankSoal;
use App\Models\InterpretasiSkor;
use App\Models\Jawaban;
use App\Models\PartUjian;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Models\SkemaPenilaian;
use App\Models\SlotUjian;
use App\Models\Soal;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PenilaianUjianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagai(Pengguna $pengguna): void
    {
        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ])->assertRedirect();
    }

    /**
     * @return array{pengguna: Pengguna, sesi: SesiUjian, soal: array<int, Soal>}
     */
    private function buatSesi(bool $buatAturan = true, ModeUjian $mode = ModeUjian::OFFICIAL): array
    {
        $pengguna = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $programTes = ProgramTes::create([
            'kode' => '999',
            'nama' => 'Tes Penilaian Dinamis',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);
        $section = Section::create([
            'program_tes_id' => $programTes->id,
            'kode' => '999001',
            'nama' => 'Reading',
            'urutan' => 1,
            'aktif' => true,
        ]);
        $bankSoal = BankSoal::create([
            'program_tes_id' => $programTes->id,
            'nama' => 'Bank Tes Penilaian Dinamis',
            'aktif' => true,
        ]);
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Penilaian Dinamis',
            'mode' => $mode->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $partUjian = PartUjian::create([
            'ujian_id' => $ujian->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'judul' => 'Reading',
            'urutan' => 1,
            'jumlah_soal' => 2,
        ]);
        $soal = collect(range(1, 2))->map(function (int $urutan) use ($bankSoal, $section): Soal {
            return Soal::create([
                'bank_soal_id' => $bankSoal->id,
                'section_id' => $section->id,
                'teks_soal' => "Pertanyaan {$urutan}",
                'pilihan_a' => 'Pilihan A',
                'pilihan_b' => 'Pilihan B',
                'pilihan_c' => 'Pilihan C',
                'pilihan_d' => 'Pilihan D',
                'kunci_jawaban' => 'A',
                'urutan' => $urutan,
            ]);
        })->values()->all();

        foreach ($soal as $dataSoal) {
            $partUjian->soalPartUjian()->create([
                'soal_id' => $dataSoal->id,
                'urutan' => $dataSoal->urutan,
            ]);
        }

        if ($buatAturan) {
            $skema = SkemaPenilaian::create([
                'program_tes_id' => $programTes->id,
                'metode_total' => 'jumlah',
                'skala_total_minimum' => 10,
                'skala_total_maksimum' => 100,
            ]);

            AturanPenilaian::create([
                'skema_penilaian_id' => $skema->id,
                'program_tes_id' => $programTes->id,
                'section_id' => $section->id,
                'kode_section' => $section->kode,
                'tabel_konversi' => [
                    0 => 10,
                    1 => 55,
                    2 => 100,
                ],
                'skor_mentah_maksimum' => 2,
                'skor_skala_minimum' => 10,
                'skor_skala_maksimum' => 100,
            ]);

            InterpretasiSkor::create([
                'skema_penilaian_id' => $skema->id,
                'program_tes_id' => $programTes->id,
                'skor_minimum' => 0,
                'skor_maksimum' => 54,
                'tingkat_cefr' => 'A1',
                'label_tingkat' => 'Beginning',
                'lulus' => false,
                'deskripsi' => 'Beginner',
            ]);

            InterpretasiSkor::create([
                'skema_penilaian_id' => $skema->id,
                'program_tes_id' => $programTes->id,
                'skor_minimum' => 55,
                'skor_maksimum' => 100,
                'tingkat_cefr' => 'A2',
                'label_tingkat' => 'Basic',
                'lulus' => true,
                'deskripsi' => 'Elementary',
            ]);
        }

        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Penilaian Dinamis',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDay(),
            'aktif' => true,
        ]);
        $slotUjian = SlotUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => now()->subMinutes(5)->format('H:i:s'),
            'waktu_selesai' => now()->addHour()->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        $sesi = SesiUjian::create([
            'slot_ujian_id' => $slotUjian->id,
            'pengguna_id' => $pengguna->id,
            'status' => StatusSesi::IN_PROGRESS,
            'dimulai_pada' => now()->subMinutes(10),
            'keaktifan_terakhir_pada' => now(),
            'jumlah_pelanggaran' => 0,
            'ditandai' => false,
        ]);

        return compact('pengguna', 'sesi', 'soal');
    }

    public function test_submit_menggunakan_semua_soal_ujian_dan_tabel_konversi(): void
    {
        $dataUjian = $this->buatSesi();
        Jawaban::create([
            'sesi_ujian_id' => $dataUjian['sesi']->id,
            'soal_id' => $dataUjian['soal'][0]->id,
            'teks_jawaban' => 'A',
        ]);

        $response = $this->actingAs($dataUjian['pengguna'])
            ->post("/ujian/sesi/{$dataUjian['sesi']->id}/serahkan");

        $response->assertRedirect(route('ujian.hasil', $dataUjian['sesi']->id));

        $sesi = $dataUjian['sesi']->fresh();
        $this->assertSame(StatusSesi::SUBMITTED, $sesi->status);
        $this->assertSame('55.0', $sesi->skor_membaca);
        $this->assertSame('0.0', $sesi->skor_menyimak);
        $this->assertSame('55.0', $sesi->skor_total);
        $this->assertSame('100.0', $sesi->skor_total_maksimum);
        $this->assertTrue($sesi->lulus);
        $this->assertSame('A2', $sesi->tingkat_cefr);
        $this->assertSame('Basic', $sesi->label_tingkat);
        $this->assertNotNull($sesi->snapshot_penilaian);
        $this->assertDatabaseHas('jawaban', [
            'id' => Jawaban::where('sesi_ujian_id', $sesi->id)->firstOrFail()->id,
            'benar' => true,
        ]);
        $this->assertDatabaseHas('hasil_penilaian', [
            'sesi_ujian_id' => $sesi->id,
            'section_id' => $dataUjian['soal'][0]->section_id,
            'jumlah_benar' => 1,
            'jumlah_soal' => 2,
            'skor_skala' => 55,
        ]);
    }

    private function submitLulus(array $dataUjian): Sertifikat
    {
        Jawaban::create([
            'sesi_ujian_id' => $dataUjian['sesi']->id,
            'soal_id' => $dataUjian['soal'][0]->id,
            'teks_jawaban' => 'A',
        ]);

        $this->actingAs($dataUjian['pengguna'])
            ->post("/ujian/sesi/{$dataUjian['sesi']->id}/serahkan")
            ->assertRedirect(route('ujian.hasil', $dataUjian['sesi']->id));

        return Sertifikat::where('sesi_ujian_id', $dataUjian['sesi']->id)->firstOrFail();
    }

    public function test_sertifikat_diterbitkan_otomatis_untuk_ujian_resmi_lulus(): void
    {
        $dataUjian = $this->buatSesi();

        Pengaturan::atur('certificate_validity_days', '30');
        Pengaturan::atur('certificate_number_format', '{nomor}/UJI/{tahun}');

        $sertifikat = $this->submitLulus($dataUjian);

        $this->assertMatchesRegularExpression(
            '/^\d{4}\/UJI\/'.now()->format('Y').'$/',
            $sertifikat->nomor_sertifikat,
        );
        $this->assertSame(64, strlen($sertifikat->verifikasi_token));
        $this->assertSame(
            $sertifikat->diterbitkan_pada->copy()->addDays(30)->toDateString(),
            $sertifikat->berlaku_hingga->toDateString(),
        );
    }

    public function test_sertifikat_tidak_diterbitkan_jika_tidak_lulus(): void
    {
        $dataUjian = $this->buatSesi();

        $this->actingAs($dataUjian['pengguna'])
            ->post("/ujian/sesi/{$dataUjian['sesi']->id}/serahkan")
            ->assertRedirect(route('ujian.hasil', $dataUjian['sesi']->id));

        $this->assertDatabaseMissing('sertifikat', [
            'sesi_ujian_id' => $dataUjian['sesi']->id,
        ]);
    }

    public function test_submit_ulang_tidak_menerbitkan_sertifikat_ganda(): void
    {
        $dataUjian = $this->buatSesi();
        $sertifikat = $this->submitLulus($dataUjian);

        $this->actingAs($dataUjian['pengguna'])
            ->post("/ujian/sesi/{$dataUjian['sesi']->id}/serahkan")
            ->assertRedirect(route('dasbor'));

        $this->assertSame(
            1,
            Sertifikat::where('sesi_ujian_id', $dataUjian['sesi']->id)->count(),
        );
        $this->assertSame(
            $sertifikat->nomor_sertifikat,
            $sertifikat->fresh()->nomor_sertifikat,
        );
    }

    public function test_format_nomor_tidak_valid_tidak_menggagalkan_submit(): void
    {
        $dataUjian = $this->buatSesi();

        Pengaturan::atur('certificate_number_format', '{nomor}');

        Jawaban::create([
            'sesi_ujian_id' => $dataUjian['sesi']->id,
            'soal_id' => $dataUjian['soal'][0]->id,
            'teks_jawaban' => 'A',
        ]);

        $this->actingAs($dataUjian['pengguna'])
            ->post("/ujian/sesi/{$dataUjian['sesi']->id}/serahkan")
            ->assertRedirect(route('ujian.hasil', $dataUjian['sesi']->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('sesi_ujian', [
            'id' => $dataUjian['sesi']->id,
            'status' => StatusSesi::SUBMITTED->value,
        ]);
        $this->assertDatabaseMissing('sertifikat', [
            'sesi_ujian_id' => $dataUjian['sesi']->id,
        ]);

        $sesi = $dataUjian['sesi']->fresh();
        $this->assertNotNull($sesi->sertifikat_gagal_pada);
        $this->assertSame(
            'Format nomor sertifikat wajib memakai placeholder {nomor} dan {tahun}.',
            $sesi->sertifikat_error,
        );
    }

    public function test_sertifikat_tidak_diterbitkan_untuk_tryout(): void
    {
        $dataUjian = $this->buatSesi();
        $dataUjian['sesi']->load('slotUjian.periodeUjian.ujian');
        $dataUjian['sesi']->slotUjian->periodeUjian->ujian->update([
            'mode' => ModeUjian::TRYOUT->value,
        ]);

        Jawaban::create([
            'sesi_ujian_id' => $dataUjian['sesi']->id,
            'soal_id' => $dataUjian['soal'][0]->id,
            'teks_jawaban' => 'A',
        ]);

        $this->actingAs($dataUjian['pengguna'])
            ->post("/ujian/sesi/{$dataUjian['sesi']->id}/serahkan")
            ->assertRedirect(route('ujian.hasil', $dataUjian['sesi']->id));

        $this->assertDatabaseMissing('sertifikat', [
            'sesi_ujian_id' => $dataUjian['sesi']->id,
        ]);
    }

    public function test_halaman_verifikasi_sertifikat_menampilkan_status_berlaku(): void
    {
        $dataUjian = $this->buatSesi();
        $sertifikat = $this->submitLulus($dataUjian);

        $this->get(route('sertifikat.verifikasi', $sertifikat->verifikasi_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Sertifikat/Verifikasi/index')
                ->where('sertifikat.aktif', true));

        $sertifikat->update(['berlaku_hingga' => now()->subDay()->toDateString()]);

        $this->get(route('sertifikat.verifikasi', $sertifikat->verifikasi_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Sertifikat/Verifikasi/index')
                ->where('sertifikat.aktif', false));

        $this->get(route('sertifikat.verifikasi', 'token-tidak-valid'))
            ->assertNotFound();
    }

    public function test_peserta_dapat_membuka_sertifikat_miliknya_dan_tidak_bisa_milik_lain(): void
    {
        $dataUjian = $this->buatSesi();
        $sertifikat = $this->submitLulus($dataUjian);

        $this->actingAs($dataUjian['pengguna'])
            ->get(route('ujian.sertifikat.detail', $sertifikat->id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Ujian/Sertifikat/Detail')
                ->where('sertifikat.certificateNo', $sertifikat->nomor_sertifikat)
                ->where('sertifikat.verificationToken', $sertifikat->verifikasi_token)
                ->where(
                    'sertifikat.qrDataUri',
                    fn (string $qrDataUri): bool => str_starts_with(
                        $qrDataUri,
                        'data:image/svg+xml;base64,',
                    ),
                ));

        $pesertaLain = Pengguna::where('email', 'demo-peserta@toefl.test')->firstOrFail();

        $this->masukSebagai($pesertaLain);

        $this->get(route('ujian.sertifikat.detail', $sertifikat->id))
            ->assertNotFound();
    }

    public function test_submit_menolak_jika_aturan_section_belum_dikonfigurasi(): void
    {
        $dataUjian = $this->buatSesi(false);

        $this->actingAs($dataUjian['pengguna'])
            ->post("/ujian/sesi/{$dataUjian['sesi']->id}/serahkan")
            ->assertSessionHas('error', 'Snapshot aturan penilaian tidak memiliki konfigurasi section.');

        $this->assertSame(StatusSesi::IN_PROGRESS, $dataUjian['sesi']->fresh()->status);
    }

    public function test_jawaban_dengan_pilihan_tidak_valid_ditolak(): void
    {
        $dataUjian = $this->buatSesi();

        $this->actingAs($dataUjian['pengguna'])
            ->postJson("/ujian/sesi/{$dataUjian['sesi']->id}/jawaban", [
                'soal_id' => $dataUjian['soal'][0]->id,
                'teks_jawaban' => 'Z',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('teks_jawaban');
    }

    public function test_jawaban_dari_soal_di_luar_ujian_ditolak(): void
    {
        $dataUjian = $this->buatSesi();
        $soalDiLuarUjian = Soal::create([
            'bank_soal_id' => $dataUjian['soal'][0]->bank_soal_id,
            'section_id' => $dataUjian['soal'][0]->section_id,
            'teks_soal' => 'Soal di luar ujian',
            'pilihan_a' => 'Pilihan A',
            'pilihan_b' => 'Pilihan B',
            'pilihan_c' => 'Pilihan C',
            'pilihan_d' => 'Pilihan D',
            'kunci_jawaban' => 'A',
            'urutan' => 3,
        ]);

        $this->actingAs($dataUjian['pengguna'])
            ->postJson("/ujian/sesi/{$dataUjian['sesi']->id}/jawaban", [
                'soal_id' => $soalDiLuarUjian->id,
                'teks_jawaban' => 'A',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('soal_id');
    }

    public function test_halaman_hasil_menampilkan_ringkasan_dan_sertifikat(): void
    {
        $dataUjian = $this->buatSesi();
        $sertifikat = $this->submitLulus($dataUjian);

        $this->actingAs($dataUjian['pengguna'])
            ->get(route('ujian.hasil', $dataUjian['sesi']->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ujian/Hasil/index')
                ->where('sesi.status', 'submitted')
                ->where('ujian.mode', 'official')
                ->where('skor.lulus', true)
                ->where('skor.total', 55)
                ->where('skor.tingkat_cefr', 'A2')
                ->where('sertifikat.nomor_sertifikat', $sertifikat->nomor_sertifikat)
                ->has('sections', 1)
                ->has('review', 2)
                ->where('review.0.nomor', 1)
                ->where('review.0.jawaban_peserta', 'A')
                ->where('review.0.benar', true)
                ->where('review.1.nomor', 2)
                ->where('review.1.jawaban_peserta', null)
                ->where('review.1.benar', false)
                ->where('ujian.tampilkan_kunci', false)
                ->missing('review.0.kunci_jawaban'));
    }

    public function test_halaman_hasil_menampilkan_sertifikat_menunggu_tinjauan_untuk_sesi_ditandai(): void
    {
        $dataUjian = $this->buatSesi();

        $dataUjian['sesi']->update([
            'ditandai' => true,
            'alasan_penandaan' => 'Pelanggaran melebihi batas 3 strike.',
            'jumlah_pelanggaran' => 4,
        ]);

        Jawaban::create([
            'sesi_ujian_id' => $dataUjian['sesi']->id,
            'soal_id' => $dataUjian['soal'][0]->id,
            'teks_jawaban' => 'A',
        ]);

        $this->actingAs($dataUjian['pengguna'])
            ->post("/ujian/sesi/{$dataUjian['sesi']->id}/serahkan")
            ->assertRedirect(route('ujian.hasil', $dataUjian['sesi']->id));

        $this->assertDatabaseMissing('sertifikat', [
            'sesi_ujian_id' => $dataUjian['sesi']->id,
        ]);

        $this->actingAs($dataUjian['pengguna'])
            ->get(route('ujian.hasil', $dataUjian['sesi']->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ujian/Hasil/index')
                ->where('sesi.ditandai', true)
                ->where('sesi.status_tinjauan', null)
                ->where('sesi.sertifikat_gagal_pada', null)
                ->where('sertifikat', null)
                ->where('skor.lulus', true));
    }

    public function test_halaman_hasil_tryout_menampilkan_kunci_jawaban(): void
    {
        $dataUjian = $this->buatSesi(mode: ModeUjian::TRYOUT);

        Jawaban::create([
            'sesi_ujian_id' => $dataUjian['sesi']->id,
            'soal_id' => $dataUjian['soal'][0]->id,
            'teks_jawaban' => 'A',
        ]);

        $this->actingAs($dataUjian['pengguna'])
            ->post("/ujian/sesi/{$dataUjian['sesi']->id}/serahkan")
            ->assertRedirect(route('ujian.hasil', $dataUjian['sesi']->id));

        $this->actingAs($dataUjian['pengguna'])
            ->get(route('ujian.hasil', $dataUjian['sesi']->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ujian/Hasil/index')
                ->where('ujian.mode', 'tryout')
                ->where('ujian.tampilkan_kunci', true)
                ->where('review.0.kunci_jawaban', 'A')
                ->where('review.1.kunci_jawaban', 'A'));
    }

    public function test_halaman_hasil_menampilkan_status_tidak_lulus_tanpa_sertifikat(): void
    {
        $dataUjian = $this->buatSesi();

        $this->actingAs($dataUjian['pengguna'])
            ->post("/ujian/sesi/{$dataUjian['sesi']->id}/serahkan")
            ->assertRedirect(route('ujian.hasil', $dataUjian['sesi']->id));

        $this->actingAs($dataUjian['pengguna'])
            ->get(route('ujian.hasil', $dataUjian['sesi']->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ujian/Hasil/index')
                ->where('skor.lulus', false)
                ->where('sertifikat', null));
    }

    public function test_halaman_hasil_tidak_dapat_dibuka_peserta_lain(): void
    {
        $dataUjian = $this->buatSesi();
        $this->submitLulus($dataUjian);

        $pesertaLain = Pengguna::where('email', 'demo-peserta@toefl.test')->firstOrFail();

        $this->masukSebagai($pesertaLain);

        $this->get(route('ujian.hasil', $dataUjian['sesi']->id))
            ->assertNotFound();
    }

    public function test_halaman_hasil_mengarahkan_kembali_jika_ujian_belum_diserahkan(): void
    {
        $dataUjian = $this->buatSesi();

        $this->actingAs($dataUjian['pengguna'])
            ->get(route('ujian.hasil', $dataUjian['sesi']->id))
            ->assertRedirect(route('ujian.kerjakan', $dataUjian['sesi']->id));
    }
}
