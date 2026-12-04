<?php

namespace Tests\Feature;

use App\Models\LangkahAlurTes;
use App\Models\Pengguna;
use App\Models\ProgramTes;
use App\Models\Section;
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

    public function test_landing_menampilkan_program_tes_aktif_dengan_section_aktif(): void
    {
        $ept = ProgramTes::where('nama', 'EPT')->firstOrFail();

        Section::create([
            'program_tes_id' => $ept->id,
            'kode' => 'NONAKTIF-LANDING',
            'nama' => 'Section Nonaktif',
            'urutan' => 99,
            'durasi_menit' => 30,
            'aktif' => false,
        ]);

        ProgramTes::create([
            'kode' => '999',
            'nama' => 'Program Nonaktif',
            'batas_pelanggaran' => 3,
            'deskripsi' => 'Tidak boleh tampil',
            'aktif' => false,
        ]);

        $page = $this->get('/')->assertOk()->inertiaPage();
        $programs = collect($page['props']['programTes']);

        $this->assertCount(1, $programs);
        $this->assertSame('EPT', $programs->first()['nama']);
        $this->assertSame('English Proficiency Test', $programs->first()['deskripsi']);
        $this->assertSame(2, $programs->first()['jumlah_section']);
        $this->assertSame(120, $programs->first()['total_durasi_menit']);
        $this->assertSame(
            ['Listening', 'Reading'],
            collect($programs->first()['sections'])->pluck('nama')->all(),
        );
    }

    public function test_landing_menampilkan_langkah_alur_tes_aktif_sesuai_urutan(): void
    {
        LangkahAlurTes::create([
            'judul' => 'Langkah Nonaktif',
            'deskripsi' => 'Tidak tampil.',
            'urutan' => 1,
            'aktif' => false,
        ]);
        LangkahAlurTes::create([
            'judul' => 'Langkah Kedua',
            'deskripsi' => 'Deskripsi kedua.',
            'urutan' => 2,
            'aktif' => true,
        ]);
        LangkahAlurTes::create([
            'judul' => 'Langkah Pertama',
            'deskripsi' => 'Deskripsi pertama.',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $page = $this->get('/')->assertOk()->inertiaPage();

        $this->assertSame(
            ['Langkah Pertama', 'Langkah Kedua'],
            collect($page['props']['alurTes'])->pluck('judul')->all(),
        );
    }
}
