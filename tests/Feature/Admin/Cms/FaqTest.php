<?php

namespace Tests\Feature\Admin\Cms;

use App\Models\Faq;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaqTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Faq::query()->delete();
    }

    private function masukSebagai(string $peran): Pengguna
    {
        $pengguna = Pengguna::where('email', $peran.'@toefl.test')->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function dataFaq(array $override = []): array
    {
        return [
            'pertanyaan' => 'Apa itu UPY Language Test?',
            'jawaban' => 'Layanan tes bahasa untuk kebutuhan akademik dan profesional.',
            'aktif' => true,
            ...$override,
        ];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/cms/faq')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/cms/faq')->assertForbidden();
    }

    public function test_admin_dapat_melihat_halaman_faq(): void
    {
        $this->masukSebagai('admin');

        Faq::create([
            ...$this->dataFaq(),
            'urutan' => 1,
        ]);

        $page = $this->get(route('admin.cms.faq.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/Cms/Faq/index', $page['component']);
        $this->assertCount(1, $page['props']['faq']);
        $this->assertSame('Apa itu UPY Language Test?', $page['props']['faq'][0]['pertanyaan']);
    }

    public function test_admin_dapat_menambah_faq_dengan_urutan_berikutnya(): void
    {
        $this->masukSebagai('admin');

        Faq::create([
            ...$this->dataFaq(['pertanyaan' => 'FAQ Lama']),
            'urutan' => 4,
        ]);

        $this->post(route('admin.cms.faq.simpan'), $this->dataFaq([
            'pertanyaan' => 'FAQ Baru',
        ]))->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('faq', [
            'pertanyaan' => 'FAQ Baru',
            'urutan' => 5,
        ]);
    }

    public function test_pertanyaan_dan_jawaban_wajib_diisi(): void
    {
        $this->masukSebagai('admin');

        $this->post(route('admin.cms.faq.simpan'), [])
            ->assertSessionHasErrors(['pertanyaan', 'jawaban']);

        $this->assertDatabaseCount('faq', 0);
    }

    public function test_admin_dapat_memperbarui_faq(): void
    {
        $this->masukSebagai('admin');

        $faq = Faq::create([
            ...$this->dataFaq(),
            'urutan' => 1,
        ]);

        $this->put(route('admin.cms.faq.perbarui', $faq), $this->dataFaq([
            'pertanyaan' => 'Pertanyaan Baru',
            'jawaban' => 'Jawaban baru.',
            'aktif' => false,
        ]))->assertRedirect()->assertSessionHas('success');

        $faq->refresh();

        $this->assertSame('Pertanyaan Baru', $faq->pertanyaan);
        $this->assertSame('Jawaban baru.', $faq->jawaban);
        $this->assertFalse($faq->aktif);
    }

    public function test_admin_dapat_menghapus_faq(): void
    {
        $this->masukSebagai('admin');

        $faq = Faq::create([
            ...$this->dataFaq(),
            'urutan' => 1,
        ]);

        $this->delete(route('admin.cms.faq.hapus', $faq))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('faq', ['id' => $faq->id]);
    }

    public function test_admin_dapat_mengubah_urutan_faq(): void
    {
        $this->masukSebagai('admin');

        $faq = collect([
            Faq::create([...$this->dataFaq(['pertanyaan' => 'FAQ 1']), 'urutan' => 1]),
            Faq::create([...$this->dataFaq(['pertanyaan' => 'FAQ 2']), 'urutan' => 2]),
            Faq::create([...$this->dataFaq(['pertanyaan' => 'FAQ 3']), 'urutan' => 3]),
        ]);

        $idsTerbalik = $faq->pluck('id')->reverse()->values()->all();

        $this->post(route('admin.cms.faq.urutkan'), [
            'faq' => $idsTerbalik,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(
            $idsTerbalik,
            Faq::query()->orderBy('urutan')->pluck('id')->all(),
        );
    }

    public function test_reorder_menolak_daftar_faq_yang_tidak_lengkap(): void
    {
        $this->masukSebagai('admin');

        $faqPertama = Faq::create([
            ...$this->dataFaq(['pertanyaan' => 'FAQ 1']),
            'urutan' => 1,
        ]);
        Faq::create([
            ...$this->dataFaq(['pertanyaan' => 'FAQ 2']),
            'urutan' => 2,
        ]);

        $this->post(route('admin.cms.faq.urutkan'), [
            'faq' => [$faqPertama->id],
        ])->assertSessionHasErrors('faq');

        $this->assertSame(1, $faqPertama->fresh()->urutan);
    }
}
