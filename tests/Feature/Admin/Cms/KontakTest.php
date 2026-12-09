<?php

namespace Tests\Feature\Admin\Cms;

use App\Models\Kontak;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KontakTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Kontak::query()->delete();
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
    private function dataKontak(array $override = []): array
    {
        return [
            'alamat' => 'Gedung A, Kampus UPY, Bantul, Yogyakarta.',
            'telepon' => '+62 813-2581-5705',
            'email' => 'languagecenter@upy.ac.id',
            'jam_operasional' => 'Senin–Jumat, 08.00–16.00 WIB',
            'maps_url' => 'https://maps.google.com/?q=UPY',
            'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3952.8442607042975!2d110.33840761151558!3d-7.806306477468923!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7a57fac27e70db%3A0x6ac4a4807ca11460!2sUniversitas%20PGRI%20Yogyakarta!5e0!3m2!1sen!2sid!4v1796476807602!5m2!1sen!2sid',
            'sosial_media' => [
                [
                    'platform' => 'instagram',
                    'url' => 'https://www.instagram.com/pusatbahasa_upy/',
                ],
                [
                    'platform' => 'whatsapp',
                    'url' => 'https://wa.me/6281325815705',
                ],
            ],
            'aktif' => true,
            ...$override,
        ];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/cms/kontak')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/cms/kontak')->assertForbidden();
    }

    public function test_admin_dapat_melihat_halaman_kontak(): void
    {
        $this->masukSebagai('admin');

        Kontak::create($this->dataKontak());

        $page = $this->get(route('admin.cms.kontak.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/Cms/Kontak/index', $page['component']);
        $this->assertSame('Gedung A, Kampus UPY, Bantul, Yogyakarta.', $page['props']['kontak']['alamat']);
        $this->assertCount(2, $page['props']['kontak']['sosial_media']);
    }

    public function test_admin_dapat_membuat_kontak_dan_social_media(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.kontak.perbarui'), $this->dataKontak())
            ->assertRedirect()
            ->assertSessionHas('success');

        $kontak = Kontak::firstOrFail();

        $this->assertSame(1, Kontak::count());
        $this->assertSame('Gedung A, Kampus UPY, Bantul, Yogyakarta.', $kontak->alamat);
        $this->assertSame('languagecenter@upy.ac.id', $kontak->email);
        $this->assertStringContainsString('google.com/maps/embed', (string) $kontak->maps_embed_url);
        $this->assertCount(2, $kontak->sosial_media);
        $this->assertSame('instagram', $kontak->sosial_media[0]['platform']);
        $this->assertSame('whatsapp', $kontak->sosial_media[1]['platform']);
    }

    public function test_admin_dapat_memperbarui_kontak_dan_social_media(): void
    {
        $this->masukSebagai('admin');

        $kontak = Kontak::create($this->dataKontak());

        $this->put(route('admin.cms.kontak.perbarui'), $this->dataKontak([
            'alamat' => 'Alamat baru.',
            'telepon' => null,
            'sosial_media' => [
                [
                    'platform' => 'youtube',
                    'url' => 'https://youtube.com/c/upyTV-media',
                ],
            ],
            'aktif' => false,
        ]))->assertRedirect()->assertSessionHas('success');

        $kontak->refresh();

        $this->assertSame('Alamat baru.', $kontak->alamat);
        $this->assertNull($kontak->telepon);
        $this->assertCount(1, $kontak->sosial_media);
        $this->assertSame('youtube', $kontak->sosial_media[0]['platform']);
        $this->assertFalse($kontak->aktif);
    }

    public function test_minimal_satu_kontak_wajib_diisi(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.kontak.perbarui'), $this->dataKontak([
            'alamat' => null,
            'telepon' => null,
            'email' => null,
        ]))->assertSessionHasErrors('alamat');

        $this->assertDatabaseCount('kontak', 0);
    }

    public function test_email_dan_url_harus_valid(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.kontak.perbarui'), $this->dataKontak([
            'email' => 'bukan-email',
            'maps_url' => 'bukan-url',
            'maps_embed_url' => 'https://example.com/embed',
            'sosial_media' => [
                [
                    'platform' => 'instagram',
                    'url' => 'bukan-url',
                ],
            ],
        ]))->assertSessionHasErrors(['email', 'maps_url', 'maps_embed_url', 'sosial_media.0.url']);
    }

    public function test_platform_social_media_harus_valid_dan_tidak_duplikat(): void
    {
        $this->masukSebagai('admin');

        $this->put(route('admin.cms.kontak.perbarui'), $this->dataKontak([
            'sosial_media' => [
                [
                    'platform' => 'instagram',
                    'url' => 'https://instagram.com/a',
                ],
                [
                    'platform' => 'instagram',
                    'url' => 'https://instagram.com/b',
                ],
            ],
        ]))->assertSessionHasErrors('sosial_media.1.platform');

        $this->put(route('admin.cms.kontak.perbarui'), $this->dataKontak([
            'sosial_media' => [
                [
                    'platform' => 'tidak-dikenal',
                    'url' => 'https://example.com',
                ],
            ],
        ]))->assertSessionHasErrors('sosial_media.0.platform');
    }
}
