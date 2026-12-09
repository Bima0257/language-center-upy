<?php

namespace Tests\Feature\Admin\Cms;

use App\Models\Pengguna;
use App\Models\VisiMisi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisiMisiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        VisiMisi::query()->delete();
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
    private function dataVisiMisi(array $override = []): array
    {
        return [
            'visi' => 'Menjadi pusat pengujian bahasa Inggris yang terpercaya dan berstandar internasional.',
            'misi' => [
                'Menyelenggarakan tes bahasa Inggris yang valid dan reliabel.',
                'Mendukung penguatan portofolio SKPI dan mobilitas global.',
            ],
            'aktif' => true,
            ...$override,
        ];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/cms/visi-misi')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/cms/visi-misi')->assertForbidden();
    }

    public function test_admin_dapat_melihat_halaman_visi_misi(): void
    {
        $this->masukSebagai('admin');

        VisiMisi::create($this->dataVisiMisi());

        $page = $this->get(route('admin.cms.visi-misi.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/Cms/VisiMisi/index', $page['component']);
        $this->assertSame(
            'Menjadi pusat pengujian bahasa Inggris yang terpercaya dan berstandar internasional.',
            $page['props']['visiMisi']['visi'],
        );
        $this->assertCount(2, $page['props']['visiMisi']['misi']);
    }

    public function test_admin_dapat_membuat_visi_misi(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.visi-misi.perbarui'), $this->dataVisiMisi())
            ->assertRedirect()
            ->assertSessionHas('success');

        $visiMisi = VisiMisi::firstOrFail();

        $this->assertSame(1, VisiMisi::count());
        $this->assertSame(
            '<p>Menjadi pusat pengujian bahasa Inggris yang terpercaya dan berstandar internasional.</p>',
            $visiMisi->visi,
        );
        $this->assertSame(
            [
                '<p>Menyelenggarakan tes bahasa Inggris yang valid dan reliabel.</p>',
                '<p>Mendukung penguatan portofolio SKPI dan mobilitas global.</p>',
            ],
            $visiMisi->misi,
        );
    }

    public function test_admin_dapat_memperbarui_visi_misi(): void
    {
        $this->masukSebagai('admin');

        $visiMisi = VisiMisi::create($this->dataVisiMisi());

        $this->put(route('admin.cms.visi-misi.perbarui'), $this->dataVisiMisi([
            'visi' => 'Visi baru UPY Language Test.',
            'misi' => ['Misi baru pertama.', 'Misi baru kedua.', 'Misi baru ketiga.'],
            'aktif' => false,
        ]))->assertRedirect()->assertSessionHas('success');

        $visiMisi->refresh();

        $this->assertSame('<p>Visi baru UPY Language Test.</p>', $visiMisi->visi);
        $this->assertCount(3, $visiMisi->misi);
        $this->assertFalse($visiMisi->aktif);
    }

    public function test_konten_html_disimpan_dan_tag_berbahaya_dibersihkan(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.visi-misi.perbarui'), $this->dataVisiMisi([
            'visi' => '<p>Visi <strong>baru</strong></p><script>alert(1)</script>',
            'misi' => [
                '<p>Misi <em>pertama</em></p><script>alert(2)</script>',
            ],
        ]))->assertRedirect()->assertSessionHas('success');

        $visiMisi = VisiMisi::firstOrFail();

        $this->assertStringContainsString('<strong>baru</strong>', $visiMisi->visi);
        $this->assertStringNotContainsString('<script', $visiMisi->visi);
        $this->assertStringContainsString('<em>pertama</em>', $visiMisi->misi[0]);
        $this->assertStringNotContainsString('<script', $visiMisi->misi[0]);
    }

    public function test_editor_kosong_tetap_ditolak(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.visi-misi.perbarui'), $this->dataVisiMisi([
            'visi' => '<p></p>',
            'misi' => ['<p></p>'],
        ]))->assertSessionHasErrors(['visi', 'misi.0']);

        $this->assertDatabaseCount('visi_misi', 0);
    }

    public function test_visi_dan_misi_wajib_diisi(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.visi-misi.perbarui'), [])
            ->assertSessionHasErrors(['visi', 'misi']);

        $this->assertDatabaseCount('visi_misi', 0);
    }

    public function test_setiap_misi_tidak_boleh_kosong(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.visi-misi.perbarui'), $this->dataVisiMisi([
            'misi' => [''],
        ]))->assertSessionHasErrors('misi.0');
    }

    public function test_misi_maksimal_sepuluh(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.visi-misi.perbarui'), $this->dataVisiMisi([
            'misi' => array_fill(0, 11, 'Misi yang sama.'),
        ]))->assertSessionHasErrors('misi');
    }
}
