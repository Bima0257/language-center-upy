<?php

namespace Tests\Feature\Admin\Cms;

use App\Models\Pengguna;
use App\Models\SlideHero;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HeroCarouselTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        SlideHero::query()->delete();
        Storage::fake('public');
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
    private function dataSlide(array $override = []): array
    {
        return [
            'judul' => 'Kuasai Tes Bahasa',
            'subjudul' => 'Cara cerdas untuk berlatih dan sukses.',
            'teks_alternatif' => 'Ilustrasi tes bahasa',
            'label_cta' => 'Jelajahi Materi',
            'url_cta' => '#features',
            'aktif' => true,
            ...$override,
        ];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/cms/hero-carousel')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/cms/hero-carousel')->assertForbidden();
    }

    public function test_admin_dapat_melihat_halaman_hero_carousel(): void
    {
        $this->masukSebagai('admin');

        SlideHero::create($this->dataSlide());

        $page = $this->get(route('admin.cms.hero-carousel.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/Cms/HeroCarousel/index', $page['component']);
        $this->assertCount(1, $page['props']['slides']);
        $this->assertSame('Kuasai Tes Bahasa', $page['props']['slides'][0]['judul']);
        $this->assertArrayHasKey('gambar_url', $page['props']['slides'][0]);
    }

    public function test_admin_dapat_menambah_slide_dengan_gambar(): void
    {
        $this->masukSebagai('admin');

        $this->post(route('admin.cms.hero-carousel.simpan'), [
            ...$this->dataSlide(),
            'gambar' => UploadedFile::fake()->image('hero.jpg', 1600, 900),
        ])->assertRedirect()->assertSessionHas('success');

        $slide = SlideHero::firstOrFail();

        $this->assertSame(1, $slide->urutan);
        $this->assertNotNull($slide->gambar);
        $this->assertStringStartsWith('hero-slides/', $slide->gambar);
        $this->assertStringEndsWith('.webp', $slide->gambar);
        Storage::disk('public')->assertExists($slide->gambar);
    }

    public function test_admin_dapat_menambah_slide_tanpa_gambar(): void
    {
        $this->masukSebagai('admin');

        $this->post(route('admin.cms.hero-carousel.simpan'), $this->dataSlide([
            'judul' => 'Slide Tanpa Gambar',
        ]))->assertRedirect()->assertSessionHas('success');

        $slide = SlideHero::firstOrFail();

        $this->assertNull($slide->gambar);
        $this->assertSame(1, $slide->urutan);
    }

    public function test_urutan_slide_berikutnya_mengikuti_slide_terakhir(): void
    {
        $this->masukSebagai('admin');

        SlideHero::create($this->dataSlide(['judul' => 'Slide Lama', 'urutan' => 4]));

        $this->post(route('admin.cms.hero-carousel.simpan'), $this->dataSlide([
            'judul' => 'Slide Baru',
        ]))->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('slide_hero', [
            'judul' => 'Slide Baru',
            'urutan' => 5,
        ]);
    }

    public function test_admin_dapat_memperbarui_slide_dan_mengganti_gambar(): void
    {
        $this->masukSebagai('admin');

        Storage::disk('public')->put('hero-slides/lama.webp', 'gambar lama');

        $slide = SlideHero::create($this->dataSlide([
            'judul' => 'Judul Lama',
            'gambar' => 'hero-slides/lama.webp',
        ]));

        $this->put(route('admin.cms.hero-carousel.perbarui', $slide), [
            ...$this->dataSlide(['judul' => 'Judul Baru']),
            'gambar' => UploadedFile::fake()->image('baru.jpg', 1600, 900),
        ])->assertRedirect()->assertSessionHas('success');

        $slide->refresh();

        $this->assertSame('Judul Baru', $slide->judul);
        $this->assertNotSame('hero-slides/lama.webp', $slide->gambar);
        $this->assertStringEndsWith('.webp', $slide->gambar);
        Storage::disk('public')->assertMissing('hero-slides/lama.webp');
        Storage::disk('public')->assertExists($slide->gambar);
    }

    public function test_update_tanpa_gambar_baru_tetap_mempertahankan_gambar_lama(): void
    {
        $this->masukSebagai('admin');

        Storage::disk('public')->put('hero-slides/lama.webp', 'gambar lama');

        $slide = SlideHero::create($this->dataSlide([
            'gambar' => 'hero-slides/lama.webp',
        ]));

        $this->put(route('admin.cms.hero-carousel.perbarui', $slide), [
            ...$this->dataSlide(['judul' => 'Judul Baru']),
            'gambar' => '',
        ])->assertRedirect()->assertSessionHas('success');

        $slide->refresh();

        $this->assertSame('hero-slides/lama.webp', $slide->gambar);
        Storage::disk('public')->assertExists('hero-slides/lama.webp');
    }

    public function test_admin_dapat_menghapus_gambar_tanpa_menggantinya(): void
    {
        $this->masukSebagai('admin');

        Storage::disk('public')->put('hero-slides/lama.webp', 'gambar lama');

        $slide = SlideHero::create($this->dataSlide([
            'gambar' => 'hero-slides/lama.webp',
        ]));

        $this->put(route('admin.cms.hero-carousel.perbarui', $slide), [
            ...$this->dataSlide(),
            'hapus_gambar' => true,
        ])->assertRedirect()->assertSessionHas('success');

        $slide->refresh();

        $this->assertNull($slide->gambar);
        Storage::disk('public')->assertMissing('hero-slides/lama.webp');
    }

    public function test_admin_dapat_menghapus_slide_dan_gambarnya(): void
    {
        $this->masukSebagai('admin');

        Storage::disk('public')->put('hero-slides/lama.webp', 'gambar lama');

        $slide = SlideHero::create($this->dataSlide([
            'gambar' => 'hero-slides/lama.webp',
        ]));

        $this->delete(route('admin.cms.hero-carousel.hapus', $slide))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('slide_hero', ['id' => $slide->id]);
        Storage::disk('public')->assertMissing('hero-slides/lama.webp');
    }

    public function test_admin_dapat_mengubah_urutan_slide(): void
    {
        $this->masukSebagai('admin');

        $slides = collect([
            SlideHero::create($this->dataSlide(['judul' => 'Slide 1', 'urutan' => 1])),
            SlideHero::create($this->dataSlide(['judul' => 'Slide 2', 'urutan' => 2])),
            SlideHero::create($this->dataSlide(['judul' => 'Slide 3', 'urutan' => 3])),
        ]);

        $idsTerbalik = $slides->pluck('id')->reverse()->values()->all();

        $this->post(route('admin.cms.hero-carousel.urutkan'), [
            'slide' => $idsTerbalik,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(
            $idsTerbalik,
            SlideHero::query()->orderBy('urutan')->pluck('id')->all(),
        );
    }

    public function test_reorder_menolak_daftar_slide_yang_tidak_lengkap(): void
    {
        $this->masukSebagai('admin');

        $slidePertama = SlideHero::create($this->dataSlide(['judul' => 'Slide 1', 'urutan' => 1]));
        SlideHero::create($this->dataSlide(['judul' => 'Slide 2', 'urutan' => 2]));

        $this->post(route('admin.cms.hero-carousel.urutkan'), [
            'slide' => [$slidePertama->id],
        ])->assertSessionHasErrors('slide');

        $this->assertSame(1, $slidePertama->fresh()->urutan);
    }

    public function test_cta_harus_diisi_berpasangan(): void
    {
        $this->masukSebagai('admin');

        $this->post(route('admin.cms.hero-carousel.simpan'), $this->dataSlide([
            'label_cta' => 'Hanya Label',
            'url_cta' => null,
        ]))->assertSessionHasErrors('url_cta');

        $this->post(route('admin.cms.hero-carousel.simpan'), $this->dataSlide([
            'label_cta' => null,
            'url_cta' => '/register',
        ]))->assertSessionHasErrors('label_cta');

        $this->assertDatabaseCount('slide_hero', 0);
    }

    public function test_url_cta_harus_berupa_path_anchor_atau_url_lengkap(): void
    {
        $this->masukSebagai('admin');

        $this->post(route('admin.cms.hero-carousel.simpan'), $this->dataSlide([
            'label_cta' => 'Klik',
            'url_cta' => 'javascript:alert(1)',
        ]))->assertSessionHasErrors('url_cta');
    }

    public function test_url_cta_menolak_protocol_relative_dan_skema_tidak_didukung(): void
    {
        $this->masukSebagai('admin');

        foreach (['//evil.example.com', '/\\evil.example.com', 'mailto:admin@example.com', 'ftp://example.com'] as $url) {
            $this->post(route('admin.cms.hero-carousel.simpan'), $this->dataSlide([
                'label_cta' => 'Klik',
                'url_cta' => $url,
            ]))->assertSessionHasErrors('url_cta');
        }

        $this->assertDatabaseCount('slide_hero', 0);
    }

    public function test_gambar_harus_berupa_gambar_yang_valid(): void
    {
        $this->masukSebagai('admin');

        $this->post(route('admin.cms.hero-carousel.simpan'), [
            ...$this->dataSlide(),
            'gambar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('gambar');

        $this->assertDatabaseCount('slide_hero', 0);
    }

    public function test_gambar_terlalu_besar_ditolak(): void
    {
        $this->masukSebagai('admin');

        $this->post(route('admin.cms.hero-carousel.simpan'), [
            ...$this->dataSlide(),
            'gambar' => UploadedFile::fake()->image('hero.jpg')->size(11 * 1024),
        ])->assertSessionHasErrors('gambar');
    }

    public function test_gambar_slide_menolak_dimensi_lebih_dari_6000(): void
    {
        $this->masukSebagai('admin');

        $this->post(route('admin.cms.hero-carousel.simpan'), [
            ...$this->dataSlide(),
            'gambar' => UploadedFile::fake()->image('lebar.jpg', 6001, 100),
        ])->assertSessionHasErrors('gambar');

        $this->assertDatabaseCount('slide_hero', 0);
    }
}
