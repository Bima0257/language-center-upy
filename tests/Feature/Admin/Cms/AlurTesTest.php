<?php

namespace Tests\Feature\Admin\Cms;

use App\Models\LangkahAlurTes;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlurTesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        LangkahAlurTes::query()->delete();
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
    private function dataLangkah(array $override = []): array
    {
        return [
            'judul' => 'Daftar Akun',
            'deskripsi' => 'Buat akun untuk memulai proses pendaftaran tes.',
            'aktif' => true,
            ...$override,
        ];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/cms/alur-tes')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/cms/alur-tes')->assertForbidden();
    }

    public function test_admin_dapat_melihat_halaman_alur_tes(): void
    {
        $this->masukSebagai('admin');

        LangkahAlurTes::create([
            ...$this->dataLangkah(),
            'urutan' => 1,
        ]);

        $page = $this->get(route('admin.cms.alur-tes.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/Cms/AlurTes/index', $page['component']);
        $this->assertCount(1, $page['props']['langkah']);
        $this->assertSame('Daftar Akun', $page['props']['langkah'][0]['judul']);
    }

    public function test_admin_dapat_menambah_langkah_dengan_urutan_berikutnya(): void
    {
        $this->masukSebagai('admin');

        LangkahAlurTes::create([
            ...$this->dataLangkah(['judul' => 'Langkah Lama']),
            'urutan' => 4,
        ]);

        $this->post(route('admin.cms.alur-tes.simpan'), $this->dataLangkah([
            'judul' => 'Langkah Baru',
        ]))->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('langkah_alur_tes', [
            'judul' => 'Langkah Baru',
            'urutan' => 5,
        ]);
    }

    public function test_judul_dan_deskripsi_wajib_diisi(): void
    {
        $this->masukSebagai('admin');

        $this->post(route('admin.cms.alur-tes.simpan'), [])
            ->assertSessionHasErrors(['judul', 'deskripsi']);

        $this->assertDatabaseCount('langkah_alur_tes', 0);
    }

    public function test_admin_dapat_memperbarui_langkah(): void
    {
        $this->masukSebagai('admin');

        $langkah = LangkahAlurTes::create([
            ...$this->dataLangkah(),
            'urutan' => 1,
        ]);

        $this->put(route('admin.cms.alur-tes.perbarui', $langkah), $this->dataLangkah([
            'judul' => 'Judul Baru',
            'deskripsi' => 'Deskripsi baru.',
            'aktif' => false,
        ]))->assertRedirect()->assertSessionHas('success');

        $langkah->refresh();

        $this->assertSame('Judul Baru', $langkah->judul);
        $this->assertSame('Deskripsi baru.', $langkah->deskripsi);
        $this->assertFalse($langkah->aktif);
    }

    public function test_admin_dapat_menghapus_langkah(): void
    {
        $this->masukSebagai('admin');

        $langkah = LangkahAlurTes::create([
            ...$this->dataLangkah(),
            'urutan' => 1,
        ]);

        $this->delete(route('admin.cms.alur-tes.hapus', $langkah))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('langkah_alur_tes', ['id' => $langkah->id]);
    }

    public function test_admin_dapat_mengubah_urutan_langkah(): void
    {
        $this->masukSebagai('admin');

        $langkah = collect([
            LangkahAlurTes::create([...$this->dataLangkah(['judul' => 'Langkah 1']), 'urutan' => 1]),
            LangkahAlurTes::create([...$this->dataLangkah(['judul' => 'Langkah 2']), 'urutan' => 2]),
            LangkahAlurTes::create([...$this->dataLangkah(['judul' => 'Langkah 3']), 'urutan' => 3]),
        ]);

        $idsTerbalik = $langkah->pluck('id')->reverse()->values()->all();

        $this->post(route('admin.cms.alur-tes.urutkan'), [
            'langkah' => $idsTerbalik,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(
            $idsTerbalik,
            LangkahAlurTes::query()->orderBy('urutan')->pluck('id')->all(),
        );
    }

    public function test_reorder_menolak_daftar_langkah_yang_tidak_lengkap(): void
    {
        $this->masukSebagai('admin');

        $langkahPertama = LangkahAlurTes::create([
            ...$this->dataLangkah(['judul' => 'Langkah 1']),
            'urutan' => 1,
        ]);
        LangkahAlurTes::create([
            ...$this->dataLangkah(['judul' => 'Langkah 2']),
            'urutan' => 2,
        ]);

        $this->post(route('admin.cms.alur-tes.urutkan'), [
            'langkah' => [$langkahPertama->id],
        ])->assertSessionHasErrors('langkah');

        $this->assertSame(1, $langkahPertama->fresh()->urutan);
    }
}
