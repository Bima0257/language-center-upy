<?php

namespace Tests\Feature\Ujian;

use App\Enums\StatusSesi;
use App\Models\BankSoal;
use App\Models\PartUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\SoalPartUjian;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PratinjauPengerjaanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagaiMahasiswa(): void
    {
        $pengguna = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);
    }

    private function masukSebagaiAdmin(): void
    {
        $pengguna = Pengguna::where('email', 'admin@ept.test')->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/preview/exam-take')->assertRedirect('/login');
    }

    public function test_mahasiswa_mendapatkan_preview_dengan_soal_mandiri(): void
    {
        $this->masukSebagaiMahasiswa();

        $this->get('/preview/exam-take?soal=10')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ujian/PratinjauPengerjaan/index')
                ->has('blocks', 5)
                ->where('blocks.0.soal.0.materiSoal.url_gambar', null)
                ->where('blocks.0.soal.0.materiSoal.memiliki_gambar', false)
                ->where('blocks.3.soal.1.materiSoal', null));
    }

    public function test_mahasiswa_tidak_melihat_sesi_ujian_peserta_lain(): void
    {
        $this->masukSebagaiMahasiswa();

        $pesertaLain = Pengguna::where('email', 'demo-peserta@ept.test')->firstOrFail();

        $this->assertTrue(
            SesiUjian::query()
                ->where('pengguna_id', $pesertaLain->id)
                ->where('status', StatusSesi::IN_PROGRESS)
                ->exists(),
        );

        $page = $this->get('/preview/exam-take?soal=10')->assertOk()->inertiaPage();

        $this->assertSame(0, $page['props']['sesiUjian']['id']);
    }

    public function test_admin_mendapatkan_preview_dari_bank_soal_dengan_kunci_jawaban(): void
    {
        $this->masukSebagaiAdmin();

        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();

        $page = $this->get(
            '/preview/exam-take?bank_soal_id='.$bankSoal->id.'&program_tes_id='.$bankSoal->program_tes_id,
        )->assertOk()->inertiaPage();

        $this->assertSame('Ujian/PratinjauPengerjaan/index', $page['component']);
        $this->assertSame($bankSoal->nama, $page['props']['overview']['judulUjian']);
        $this->assertNotEmpty($page['props']['blocks']);
        $this->assertTrue($page['props']['showAnswerKey']);
        $this->assertArrayHasKey('kunci_jawaban', $page['props']['blocks'][0]['soal'][0]);
        $this->assertSame(
            route('pustaka-soal.daftar', ['bank_soal_id' => $bankSoal->id]),
            $page['props']['manageUrl'],
        );
    }

    public function test_admin_mendapatkan_preview_dari_susunan_ujian_aktual(): void
    {
        $this->masukSebagaiAdmin();

        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();
        $partUjian = PartUjian::where('ujian_id', $ujian->id)->orderBy('urutan')->firstOrFail();
        $barisSoal = SoalPartUjian::where('part_ujian_id', $partUjian->id)->orderBy('urutan')->get();
        $soalPertama = $barisSoal->firstOrFail();
        $soalKedua = $barisSoal->get(1);

        if ($soalKedua !== null) {
            $urutanPertama = $soalPertama->urutan;
            $urutanKedua = $soalKedua->urutan;

            $soalPertama->update(['urutan' => 999]);
            $soalKedua->update(['urutan' => $urutanPertama]);
            $soalPertama->update(['urutan' => $urutanKedua]);
        }

        $page = $this->get(route('admin.ujian.pratinjau', $ujian))->assertOk()->inertiaPage();
        $expectedQuestionIds = PartUjian::where('ujian_id', $ujian->id)
            ->orderBy('urutan')
            ->get()
            ->flatMap(fn (PartUjian $section) => $section->soalPartUjian()->orderBy('urutan')->pluck('soal_id'))
            ->values()
            ->all();
        $actualQuestionIds = collect($page['props']['blocks'])
            ->flatMap(fn (array $block) => collect($block['soal'])->pluck('id'))
            ->values()
            ->all();

        $this->assertSame('Ujian/PratinjauPengerjaan/index', $page['component']);
        $this->assertSame($ujian->judul, $page['props']['overview']['judulUjian']);
        $this->assertSame(count($expectedQuestionIds), $page['props']['overview']['jumlahSoal']);
        $this->assertSame($expectedQuestionIds, $actualQuestionIds);
        $this->assertArrayNotHasKey('showAnswerKey', $page['props']);
        $this->assertArrayNotHasKey('kunci_jawaban', $page['props']['blocks'][0]['soal'][0]);
        $this->assertNotNull($page['props']['blocks'][0]['partSoal']['id']);
        $this->assertSame(
            5,
            collect($page['props']['blocks'])
                ->pluck('partSoal.id')
                ->unique()
                ->count(),
        );

        $overviewParts = collect($page['props']['overview']['section'])
            ->flatMap(fn (array $section) => collect($section['partSoal']))
            ->values();
        $this->assertSame(5, $overviewParts->count());

        $listeningOverview = collect($page['props']['overview']['section'])
            ->firstWhere('nama', 'Listening');
        $this->assertNotNull($listeningOverview);
        $listeningPartSatu = collect($listeningOverview['partSoal'])
            ->firstWhere('nama', 'Part 1');
        $this->assertNotNull($listeningPartSatu);
        $this->assertSame(20, $listeningPartSatu['jumlahSoal']);

        $this->assertSame(route('admin.ujian.detail', $ujian), $page['props']['backUrl']);
        $this->assertSame(route('admin.ujian.detail', $ujian), $page['props']['manageUrl']);

        $materiPratinjau = collect($page['props']['blocks'])
            ->flatMap(fn (array $block) => $block['soal'])
            ->pluck('materiSoal')
            ->filter()
            ->unique('id')
            ->values();

        $this->assertCount(29, $materiPratinjau);
        $this->assertSame(13, $materiPratinjau->where('memiliki_gambar', true)->count());
        $this->assertSame(16, $materiPratinjau->where('memiliki_gambar', false)->count());

        foreach ($materiPratinjau as $materiSoal) {
            if ($materiSoal['memiliki_gambar']) {
                $this->assertSame('assets/image/default/4.png', $materiSoal['url_gambar']);
            } else {
                $this->assertNull($materiSoal['url_gambar']);
            }
        }
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_preview_ujian(): void
    {
        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        $this->get(route('admin.ujian.pratinjau', $ujian))->assertRedirect('/login');
    }

    public function test_mahasiswa_ditolak_membuka_preview_ujian(): void
    {
        $this->masukSebagaiMahasiswa();

        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        $this->get(route('admin.ujian.pratinjau', $ujian))->assertForbidden();
    }

    public function test_admin_membuka_soal_terpilih_langsung_di_preview_bank(): void
    {
        $this->masukSebagaiAdmin();

        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();
        $soal = Soal::where('bank_soal_id', $bankSoal->id)
            ->orderBy('urutan')
            ->skip(1)
            ->firstOrFail();

        $page = $this->get(
            '/preview/exam-take?bank_soal_id='.$bankSoal->id
                .'&program_tes_id='.$bankSoal->program_tes_id
                .'&soal_id='.$soal->id,
        )->assertOk()->inertiaPage();

        $this->assertSame($soal->id, $page['props']['initialSoalId']);
    }

    public function test_route_preview_soal_lama_sudah_dihapus(): void
    {
        $this->masukSebagaiAdmin();

        $soal = Soal::whereNotNull('bank_soal_id')->firstOrFail();

        $this->get('/pustaka-soal/soal/'.$soal->id.'/pratinjau')
            ->assertNotFound();
    }

    public function test_mahasiswa_ditolak_membuka_preview_bank_soal(): void
    {
        $this->masukSebagaiMahasiswa();

        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();

        $this->get('/preview/exam-take?bank_soal_id='.$bankSoal->id)
            ->assertForbidden();
    }
}
