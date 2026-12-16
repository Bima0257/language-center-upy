<?php

namespace Tests\Feature\DataInduk;

use App\Models\AturanPenilaian;
use App\Models\Pengguna;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\SkemaPenilaian;
use App\Models\Ujian;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AturanPenilaianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        Ujian::query()->update(['aktif' => false]);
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

    private function skema(ProgramTes $programTes): SkemaPenilaian
    {
        return SkemaPenilaian::where('program_tes_id', $programTes->id)->firstOrFail();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/data-induk/aturan-penilaian')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $section = Section::where('program_tes_id', $programTes->id)->firstOrFail();
        $skema = $this->skema($programTes);

        $this->get('/admin/data-induk/aturan-penilaian')->assertForbidden();
        $this->get("/admin/data-induk/aturan-penilaian/skema/{$skema->id}/section/{$section->id}/ubah")
            ->assertForbidden();
    }

    public function test_admin_dapat_melihat_dan_menyimpan_aturan_penilaian(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $section = Section::where('program_tes_id', $programTes->id)
            ->where('nama', 'Reading')
            ->firstOrFail();
        $skema = $this->skema($programTes);

        $this->get('/admin/data-induk/aturan-penilaian')->assertOk();
        $this->get("/admin/data-induk/aturan-penilaian/program-tes/{$programTes->id}")->assertOk();
        $this->get("/admin/data-induk/aturan-penilaian/skema/{$skema->id}/section/{$section->id}/ubah")
            ->assertOk();

        $this->put(
            "/admin/data-induk/aturan-penilaian/skema/{$skema->id}/section/{$section->id}",
            [
                'tabel_konversi' => [0 => 100, 1 => 155, 2 => 200],
                'skor_mentah_maksimum' => 2,
                'skor_skala_minimum' => 100,
                'skor_skala_maksimum' => 200,
            ],
        )->assertRedirect("/admin/data-induk/aturan-penilaian/program-tes/{$programTes->id}");

        $aturan = AturanPenilaian::where('skema_penilaian_id', $skema->id)
            ->where('section_id', $section->id)
            ->firstOrFail();

        $this->assertSame(2, $aturan->skor_mentah_maksimum);
        $this->assertSame(100, $aturan->skor_skala_minimum);
        $this->assertSame(200, $aturan->skor_skala_maksimum);
        $this->assertEquals([0 => 100, 1 => 155, 2 => 200], $aturan->tabel_konversi);
    }

    public function test_skor_skala_dihitung_ulang_dari_tabel_konversi(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $section = Section::where('program_tes_id', $programTes->id)
            ->where('nama', 'Reading')
            ->firstOrFail();
        $skema = $this->skema($programTes);

        $this->put(
            "/admin/data-induk/aturan-penilaian/skema/{$skema->id}/section/{$section->id}",
            [
                'tabel_konversi' => [0 => 100, 1 => 150, 2 => 200],
                'skor_mentah_maksimum' => 2,
                'skor_skala_minimum' => 0,
                'skor_skala_maksimum' => 400,
            ],
        )->assertRedirect();

        $aturan = AturanPenilaian::where('skema_penilaian_id', $skema->id)
            ->where('section_id', $section->id)
            ->firstOrFail();

        $this->assertSame(2, $aturan->skor_mentah_maksimum);
        $this->assertSame(100, $aturan->skor_skala_minimum);
        $this->assertSame(200, $aturan->skor_skala_maksimum);
    }

    public function test_tabel_konversi_harus_lengkap(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $section = Section::where('program_tes_id', $programTes->id)
            ->where('nama', 'Reading')
            ->firstOrFail();
        $skema = $this->skema($programTes);

        $this->put(
            "/admin/data-induk/aturan-penilaian/skema/{$skema->id}/section/{$section->id}",
            [
                'tabel_konversi' => [0 => 100],
                'skor_mentah_maksimum' => 2,
                'skor_skala_minimum' => 100,
                'skor_skala_maksimum' => 200,
            ],
        )->assertSessionHasErrors('tabel_konversi');
    }

    public function test_setiap_program_tes_hanya_memiliki_satu_skema(): void
    {
        $programTes = ProgramTes::create([
            'kode' => '010',
            'nama' => 'Program Tes Skema Tunggal',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);

        $layanan = app(LayananAturanPenilaian::class);
        $dataPertama = $layanan->dataDetail($programTes);
        $dataKedua = $layanan->dataDetail($programTes);

        $this->assertSame($dataPertama['skema']->id, $dataKedua['skema']->id);
        $this->assertSame(1, SkemaPenilaian::where('program_tes_id', $programTes->id)->count());
    }

    public function test_aturan_penilaian_tidak_dapat_disimpan_saat_ujian_aktif(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $section = Section::where('program_tes_id', $programTes->id)
            ->where('nama', 'Reading')
            ->firstOrFail();
        $skema = $this->skema($programTes);

        Ujian::where('program_tes_id', $programTes->id)->update(['aktif' => true]);

        $this->put(
            "/admin/data-induk/aturan-penilaian/skema/{$skema->id}/section/{$section->id}",
            [
                'tabel_konversi' => [0 => 100, 1 => 155, 2 => 200],
                'skor_mentah_maksimum' => 2,
                'skor_skala_minimum' => 100,
                'skor_skala_maksimum' => 200,
            ],
        )->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseMissing('aturan_penilaian', [
            'skema_penilaian_id' => $skema->id,
            'section_id' => $section->id,
            'skor_mentah_maksimum' => 2,
        ]);
    }

    public function test_tabel_konversi_menurun_ditolak(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $section = Section::where('program_tes_id', $programTes->id)
            ->where('nama', 'Reading')
            ->firstOrFail();
        $skema = $this->skema($programTes);

        $this->put(
            "/admin/data-induk/aturan-penilaian/skema/{$skema->id}/section/{$section->id}",
            [
                'tabel_konversi' => [0 => 100, 1 => 120, 2 => 110],
                'skor_mentah_maksimum' => 2,
                'skor_skala_minimum' => 100,
                'skor_skala_maksimum' => 200,
            ],
        )->assertSessionHasErrors('tabel_konversi');
    }

    public function test_nilai_konversi_di_luar_rentang_ditolak(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $section = Section::where('program_tes_id', $programTes->id)
            ->where('nama', 'Reading')
            ->firstOrFail();
        $skema = $this->skema($programTes);

        $this->put(
            "/admin/data-induk/aturan-penilaian/skema/{$skema->id}/section/{$section->id}",
            [
                'tabel_konversi' => [0 => 100, 1 => 150, 2 => 250],
                'skor_mentah_maksimum' => 2,
                'skor_skala_minimum' => 100,
                'skor_skala_maksimum' => 200,
            ],
        )->assertSessionHasErrors('tabel_konversi');
    }

    public function test_tabel_konversi_semua_nol_ditolak(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $section = Section::where('program_tes_id', $programTes->id)
            ->where('nama', 'Reading')
            ->firstOrFail();
        $skema = $this->skema($programTes);

        $this->put(
            "/admin/data-induk/aturan-penilaian/skema/{$skema->id}/section/{$section->id}",
            [
                'tabel_konversi' => [0 => 0, 1 => 0],
                'skor_mentah_maksimum' => 1,
                'skor_skala_minimum' => 0,
                'skor_skala_maksimum' => 1,
            ],
        )->assertSessionHasErrors('tabel_konversi');
    }

    public function test_section_dari_program_tes_lain_ditolak(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $programTesLain = ProgramTes::create([
            'kode' => '778',
            'nama' => 'Program Tes Lain Aturan Penilaian',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);
        $sectionLain = Section::create([
            'program_tes_id' => $programTesLain->id,
            'kode' => '778001',
            'nama' => 'Section Program Tes Lain',
            'urutan' => 1,
            'durasi_menit' => 30,
            'aktif' => true,
        ]);
        $skema = $this->skema($programTes);

        $this->get("/admin/data-induk/aturan-penilaian/skema/{$skema->id}/section/{$sectionLain->id}/ubah")
            ->assertNotFound();

        $this->put(
            "/admin/data-induk/aturan-penilaian/skema/{$skema->id}/section/{$sectionLain->id}",
            [
                'tabel_konversi' => [0 => 100, 1 => 150, 2 => 200],
                'skor_mentah_maksimum' => 2,
                'skor_skala_minimum' => 100,
                'skor_skala_maksimum' => 200,
            ],
        )->assertNotFound();
    }

    public function test_total_skala_skema_diperbarui_setelah_menyimpan_aturan(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $section = Section::where('program_tes_id', $programTes->id)
            ->where('nama', 'Reading')
            ->firstOrFail();
        $skema = $this->skema($programTes);

        $this->put(
            "/admin/data-induk/aturan-penilaian/skema/{$skema->id}/section/{$section->id}",
            [
                'tabel_konversi' => [0 => 110, 1 => 160, 2 => 210],
                'skor_mentah_maksimum' => 2,
                'skor_skala_minimum' => 100,
                'skor_skala_maksimum' => 300,
            ],
        )->assertRedirect();

        $skema->refresh();

        $this->assertSame(210.0, (float) $skema->skala_total_minimum);
        $this->assertSame(410.0, (float) $skema->skala_total_maksimum);
    }

    public function test_halaman_detail_menampilkan_jumlah_soal_maksimum_bank_per_section(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();

        $page = $this->get("/admin/data-induk/aturan-penilaian/program-tes/{$programTes->id}")
            ->assertOk()
            ->inertiaPage();

        $aturan = collect($page['props']['aturanPenilaian'])->firstWhere('nama_section', 'Reading');

        $this->assertNotNull($aturan);
        $this->assertArrayHasKey('jumlah_soal_maksimum_bank', $aturan);
        $this->assertGreaterThanOrEqual(50, $aturan['jumlah_soal_maksimum_bank']);
    }

    public function test_simulasi_penilaian_menghitung_skor_dan_memvalidasi_raw_maksimum(): void
    {
        $this->masukSebagai('admin');
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $skema = $this->skema($programTes);
        $aturan = AturanPenilaian::where('skema_penilaian_id', $skema->id)->get();

        $jumlahBenar = $aturan->mapWithKeys(fn (AturanPenilaian $item): array => [$item->section_id => 1])->all();

        $this->post("/admin/data-induk/aturan-penilaian/skema/{$skema->id}/simulasi", [
            'jumlah_benar' => $jumlahBenar,
        ])->assertRedirect()->assertSessionHas('simulasi');

        $simulasi = session('simulasi');
        $this->assertArrayHasKey('total', $simulasi);
        $this->assertArrayHasKey('hasil', $simulasi);
        $this->assertCount($aturan->count(), $simulasi['hasil']);

        $sectionPertama = $aturan->first();
        $this->post("/admin/data-induk/aturan-penilaian/skema/{$skema->id}/simulasi", [
            'jumlah_benar' => [
                $sectionPertama->section_id => (int) $sectionPertama->skor_mentah_maksimum + 1,
            ],
        ])->assertSessionHasErrors('jumlah_benar.'.$sectionPertama->section_id);
    }
}
