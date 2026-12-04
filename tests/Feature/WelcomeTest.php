<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\SlideHero;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WelcomeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Storage::fake('public');
    }

    public function test_landing_menampilkan_slide_hero_aktif_sesuai_urutan(): void
    {
        Storage::disk('public')->put('hero-slides/kedua.webp', 'gambar');

        SlideHero::create([
            'judul' => 'Slide Nonaktif',
            'urutan' => 1,
            'aktif' => false,
        ]);
        SlideHero::create([
            'judul' => 'Slide Pertama',
            'subjudul' => 'Subjudul pertama',
            'urutan' => 1,
            'aktif' => true,
        ]);
        SlideHero::create([
            'judul' => 'Slide Kedua',
            'gambar' => 'hero-slides/kedua.webp',
            'teks_alternatif' => 'Ilustrasi slide kedua',
            'label_cta' => 'Mulai',
            'url_cta' => '/register',
            'urutan' => 2,
            'aktif' => true,
        ]);

        $page = $this->get('/')->assertOk()->inertiaPage();

        $this->assertSame('Welcome/index', $page['component']);
        $this->assertSame(
            ['Slide Pertama', 'Slide Kedua'],
            collect($page['props']['slides'])->pluck('judul')->all(),
        );
        $this->assertStringContainsString(
            '/storage/hero-slides/kedua.webp',
            (string) $page['props']['slides'][1]['gambar_url'],
        );
        $this->assertSame('Ilustrasi slide kedua', $page['props']['slides'][1]['teks_alternatif']);
        $this->assertSame('/register', $page['props']['slides'][1]['url_cta']);
    }

    public function test_pengguna_login_diarahkan_ke_dasbor_dari_landing(): void
    {
        $pengguna = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();

        $this->actingAs($pengguna)
            ->get('/')
            ->assertRedirect(route('dasbor'));
    }
}
