<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\KeunggulanPlatform;
use App\Models\Kontak;
use App\Models\LangkahAlurTes;
use App\Models\Pengguna;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\SlideHero;
use App\Models\TentangKami;
use App\Models\VisiMisi;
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

        SlideHero::query()->delete();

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
        $pengguna = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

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
        LangkahAlurTes::query()->delete();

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

    public function test_landing_menampilkan_faq_aktif_sesuai_urutan(): void
    {
        Faq::query()->delete();

        Faq::create([
            'pertanyaan' => 'FAQ Nonaktif',
            'jawaban' => 'Tidak tampil.',
            'urutan' => 1,
            'aktif' => false,
        ]);
        Faq::create([
            'pertanyaan' => 'FAQ Kedua',
            'jawaban' => 'Jawaban kedua.',
            'urutan' => 2,
            'aktif' => true,
        ]);
        Faq::create([
            'pertanyaan' => 'FAQ Pertama',
            'jawaban' => 'Jawaban pertama.',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $page = $this->get('/')->assertOk()->inertiaPage();

        $this->assertSame(
            ['FAQ Pertama', 'FAQ Kedua'],
            collect($page['props']['faq'])->pluck('pertanyaan')->all(),
        );
    }

    public function test_landing_menampilkan_keunggulan_aktif_sesuai_urutan(): void
    {
        KeunggulanPlatform::query()->delete();

        KeunggulanPlatform::create([
            'judul' => 'Keunggulan Nonaktif',
            'deskripsi' => 'Tidak tampil.',
            'ikon' => 'device-laptop',
            'urutan' => 1,
            'aktif' => false,
        ]);
        KeunggulanPlatform::create([
            'judul' => 'Keunggulan Kedua',
            'deskripsi' => 'Deskripsi kedua.',
            'ikon' => 'calendar',
            'urutan' => 2,
            'aktif' => true,
        ]);
        KeunggulanPlatform::create([
            'judul' => 'Keunggulan Pertama',
            'deskripsi' => 'Deskripsi pertama.',
            'ikon' => 'device-laptop',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $page = $this->get('/')->assertOk()->inertiaPage();

        $this->assertSame(
            ['Keunggulan Pertama', 'Keunggulan Kedua'],
            collect($page['props']['keunggulan'])->pluck('judul')->all(),
        );
    }

    public function test_landing_menampilkan_tentang_yang_aktif(): void
    {
        TentangKami::query()->firstOrFail()->update([
            'judul' => 'Tentang UPY Language Test',
            'nama' => 'Universitas PGRI Yogyakarta',
            'deskripsi' => 'Deskripsi tentang.',
            'poin' => [
                ['judul' => 'Poin Pertama', 'deskripsi' => 'Deskripsi poin pertama.'],
                ['judul' => 'Poin Kedua', 'deskripsi' => null],
            ],
            'gambar' => null,
            'aktif' => true,
        ]);

        $page = $this->get('/')->assertOk()->inertiaPage();

        $this->assertSame('Tentang UPY Language Test', $page['props']['tentang']['judul']);
        $this->assertSame('Universitas PGRI Yogyakarta', $page['props']['tentang']['nama']);
        $this->assertArrayNotHasKey('nama_unit', $page['props']['tentang']);
        $this->assertNull($page['props']['tentang']['gambar_url']);
        $this->assertSame(
            ['Poin Pertama', 'Poin Kedua'],
            collect($page['props']['tentang']['poin'])->pluck('judul')->all(),
        );
        $this->assertSame('Deskripsi poin pertama.', $page['props']['tentang']['poin'][0]['deskripsi']);
        $this->assertNull($page['props']['tentang']['poin'][1]['deskripsi']);

        TentangKami::query()->firstOrFail()->update(['aktif' => false]);

        $page = $this->get('/')->assertOk()->inertiaPage();

        $this->assertNull($page['props']['tentang']);
    }

    public function test_landing_menampilkan_visi_misi_yang_aktif(): void
    {
        VisiMisi::query()->firstOrFail()->update([
            'visi' => 'Visi UPY Language Test.',
            'misi' => [
                'Misi pertama.',
                'Misi kedua.',
            ],
            'aktif' => true,
        ]);

        $page = $this->get('/')->assertOk()->inertiaPage();

        $this->assertSame('Visi UPY Language Test.', $page['props']['visiMisi']['visi']);
        $this->assertSame(['Misi pertama.', 'Misi kedua.'], $page['props']['visiMisi']['misi']);

        VisiMisi::query()->firstOrFail()->update(['aktif' => false]);

        $page = $this->get('/')->assertOk()->inertiaPage();

        $this->assertNull($page['props']['visiMisi']);
    }

    public function test_landing_menampilkan_kontak_dan_social_media_yang_aktif(): void
    {
        Kontak::query()->firstOrFail()->update([
            'alamat' => 'Gedung A, Kampus UPY.',
            'telepon' => '+62 813-2581-5705',
            'email' => 'languagecenter@upy.ac.id',
            'jam_operasional' => 'Senin–Jumat, 08.00–16.00 WIB',
            'maps_url' => 'https://maps.google.com/?q=UPY',
            'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3952.8442607042975!2d110.33840761151558!3d-7.806306477468923!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7a57fac27e70db%3A0x6ac4a4807ca11460!2sUniversitas%20PGRI%20Yogyakarta!5e0!3m2!1sen!2sid!4v1796476807602!5m2!1sen!2sid',
            'sosial_media' => [
                ['platform' => 'instagram', 'url' => 'https://instagram.com/upy'],
                ['platform' => 'whatsapp', 'url' => 'https://wa.me/6281325815705'],
            ],
            'aktif' => true,
        ]);

        $page = $this->get('/')->assertOk()->inertiaPage();

        $this->assertSame('Gedung A, Kampus UPY.', $page['props']['kontak']['alamat']);
        $this->assertStringContainsString(
            'google.com/maps/embed',
            (string) $page['props']['kontak']['maps_embed_url'],
        );
        $this->assertSame(
            ['instagram', 'whatsapp'],
            collect($page['props']['kontak']['sosial_media'])->pluck('platform')->all(),
        );

        Kontak::query()->firstOrFail()->update(['aktif' => false]);

        $page = $this->get('/')->assertOk()->inertiaPage();

        $this->assertNull($page['props']['kontak']);
    }

    public function test_landing_menyediakan_opsi_subjek_kontak(): void
    {
        $page = $this->get('/')->assertOk()->inertiaPage();

        $this->assertCount(6, $page['props']['subjekKontak']);
        $this->assertSame('informasi_program_tes', $page['props']['subjekKontak'][0]['value']);
        $this->assertSame('Informasi Program Tes', $page['props']['subjekKontak'][0]['label']);
    }
}
