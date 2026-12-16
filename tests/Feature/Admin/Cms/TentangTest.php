<?php

namespace Tests\Feature\Admin\Cms;

use App\Models\Pengguna;
use App\Models\TentangKami;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TentangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        TentangKami::query()->delete();
        Storage::fake('public');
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

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function dataTentang(array $override = []): array
    {
        return [
            'judul' => 'Tentang UPY Language Test',
            'nama' => 'Universitas PGRI Yogyakarta',
            'deskripsi' => 'Platform pengujian bahasa Inggris untuk kebutuhan akademik dan profesional.',
            'aktif' => true,
            ...$override,
        ];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/cms/tentang')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/cms/tentang')->assertForbidden();
    }

    public function test_admin_dapat_melihat_halaman_tentang(): void
    {
        $this->masukSebagai('admin');

        TentangKami::create([
            ...$this->dataTentang(),
            'gambar' => null,
        ]);

        $page = $this->get(route('admin.cms.tentang.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/Cms/Tentang/index', $page['component']);
        $this->assertSame('Tentang UPY Language Test', $page['props']['tentang']['judul']);
        $this->assertSame('Universitas PGRI Yogyakarta', $page['props']['tentang']['nama']);
    }

    public function test_admin_dapat_membuat_tentang_dengan_gambar(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.tentang.perbarui'), [
            ...$this->dataTentang(),
            'gambar' => UploadedFile::fake()->image('tentang.jpg', 1600, 1200),
        ])->assertRedirect()->assertSessionHas('success');

        $tentang = TentangKami::firstOrFail();

        $this->assertSame(1, TentangKami::count());
        $this->assertSame('Tentang UPY Language Test', $tentang->judul);
        $this->assertSame('Universitas PGRI Yogyakarta', $tentang->nama);
        $this->assertNotNull($tentang->gambar);
        $this->assertStringStartsWith('tentang-kami/', $tentang->gambar);
        Storage::disk('public')->assertExists($tentang->gambar);
    }

    public function test_gambar_tentang_harus_berupa_gambar_yang_valid(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.tentang.perbarui'), [
            ...$this->dataTentang(),
            'gambar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('gambar');

        $this->assertDatabaseCount('tentang_kami', 0);
    }

    public function test_gambar_tentang_menolak_dimensi_lebih_dari_6000(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.tentang.perbarui'), [
            ...$this->dataTentang(),
            'gambar' => UploadedFile::fake()->image('lebar.jpg', 6001, 100),
        ])->assertSessionHasErrors('gambar');

        $this->assertDatabaseCount('tentang_kami', 0);
    }

    public function test_admin_dapat_memperbarui_tentang_dan_mengganti_gambar(): void
    {
        $this->masukSebagai('admin');

        Storage::disk('public')->put('tentang-kami/lama.webp', 'gambar lama');

        $tentang = TentangKami::create([
            ...$this->dataTentang(['judul' => 'Judul Lama']),
            'gambar' => 'tentang-kami/lama.webp',
        ]);

        $this->put(route('admin.cms.tentang.perbarui'), [
            ...$this->dataTentang(['judul' => 'Judul Baru']),
            'gambar' => UploadedFile::fake()->image('baru.jpg', 1600, 1200),
        ])->assertRedirect()->assertSessionHas('success');

        $tentang->refresh();

        $this->assertSame('Judul Baru', $tentang->judul);
        $this->assertNotSame('tentang-kami/lama.webp', $tentang->gambar);
        Storage::disk('public')->assertMissing('tentang-kami/lama.webp');
        Storage::disk('public')->assertExists($tentang->gambar);
        $this->assertSame(1, TentangKami::count());
    }

    public function test_gambar_tentang_tetap_tersimpan_saat_update_tanpa_gambar_baru(): void
    {
        $this->masukSebagai('admin');

        Storage::disk('public')->put('tentang-kami/lama.webp', 'gambar lama');

        $tentang = TentangKami::create([
            ...$this->dataTentang(),
            'gambar' => 'tentang-kami/lama.webp',
        ]);

        $this->put(route('admin.cms.tentang.perbarui'), [
            ...$this->dataTentang(),
            'gambar' => null,
            'hapus_gambar' => true,
        ])->assertRedirect()->assertSessionHas('success');

        $tentang->refresh();

        $this->assertSame('tentang-kami/lama.webp', $tentang->gambar);
        Storage::disk('public')->assertExists('tentang-kami/lama.webp');
    }

    public function test_judul_nama_dan_deskripsi_wajib_diisi(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.tentang.perbarui'), [])
            ->assertSessionHasErrors(['judul', 'nama', 'deskripsi']);

        $this->assertDatabaseCount('tentang_kami', 0);
    }

    public function test_nama_maksimal_150_karakter(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.tentang.perbarui'), $this->dataTentang([
            'nama' => str_repeat('a', 151),
        ]))->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('tentang_kami', 0);
    }

    public function test_admin_dapat_menyimpan_poin_tentang(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.tentang.perbarui'), [
            ...$this->dataTentang(),
            'poin' => [
                [
                    'judul' => 'Standar Validitas Internasional & Mitra Resmi ETS',
                    'deskripsi' => 'Mengacu pada standar pengujian internasional.',
                ],
                [
                    'judul' => 'Penguatan Portofolio SKPI & Mobilitas Global',
                    'deskripsi' => null,
                ],
                [
                    'judul' => 'Layanan Civitas Akademika & Masyarakat Umum',
                    'deskripsi' => 'Melayani mahasiswa dan masyarakat umum.',
                ],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $tentang = TentangKami::firstOrFail();

        $this->assertCount(3, $tentang->poin);
        $this->assertSame(
            [
                'Standar Validitas Internasional & Mitra Resmi ETS',
                'Penguatan Portofolio SKPI & Mobilitas Global',
                'Layanan Civitas Akademika & Masyarakat Umum',
            ],
            collect($tentang->poin)->pluck('judul')->all(),
        );
        $this->assertSame('Mengacu pada standar pengujian internasional.', $tentang->poin[0]['deskripsi']);
        $this->assertNull($tentang->poin[1]['deskripsi']);
    }

    public function test_poin_tentang_wajib_memiliki_judul(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.tentang.perbarui'), [
            ...$this->dataTentang(),
            'poin' => [
                [
                    'judul' => '',
                    'deskripsi' => 'Deskripsi tanpa judul.',
                ],
            ],
        ])->assertSessionHasErrors('poin.0.judul');
    }

    public function test_admin_dapat_mengosongkan_poin_tentang(): void
    {
        $this->masukSebagai('admin');

        $tentang = TentangKami::create([
            ...$this->dataTentang(),
            'poin' => [
                ['judul' => 'Poin Lama', 'deskripsi' => null],
            ],
        ]);

        $this->put(route('admin.cms.tentang.perbarui'), [
            ...$this->dataTentang(),
            'poin' => [],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame([], $tentang->fresh()->poin);
    }

    public function test_deskripsi_tentang_disimpan_sebagai_html_dan_disensor(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.tentang.perbarui'), $this->dataTentang([
            'deskripsi' => '<p>Deskripsi <strong>baru</strong></p><script>alert(1)</script>',
        ]))->assertRedirect()->assertSessionHas('success');

        $tentang = TentangKami::firstOrFail();

        $this->assertStringContainsString('<strong>baru</strong>', $tentang->deskripsi);
        $this->assertStringNotContainsString('<script', $tentang->deskripsi);
    }

    public function test_editor_deskripsi_kosong_tetap_ditolak(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.tentang.perbarui'), $this->dataTentang([
            'deskripsi' => '<p></p>',
        ]))->assertSessionHasErrors('deskripsi');

        $this->assertDatabaseCount('tentang_kami', 0);
    }
}
