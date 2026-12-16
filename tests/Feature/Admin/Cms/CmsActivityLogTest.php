<?php

namespace Tests\Feature\Admin\Cms;

use App\Enums\SubjekPesanKontak;
use App\Models\Faq;
use App\Models\Pengguna;
use App\Models\PesanKontak;
use App\Models\SlideHero;
use App\Models\TentangKami;
use App\Models\VisiMisi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class CmsActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Activity::query()->delete();
        Faq::query()->delete();
        SlideHero::query()->delete();
        TentangKami::query()->delete();
        VisiMisi::query()->delete();
    }

    private function masukSebagaiAdmin(): Pengguna
    {
        $admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        return $admin;
    }

    public function test_siklus_hero_dicatat_dengan_event_cms(): void
    {
        $this->masukSebagaiAdmin();

        $data = [
            'judul' => 'Slide Audit',
            'subjudul' => 'Subjudul audit',
            'teks_alternatif' => 'Gambar audit',
            'label_cta' => 'Lihat',
            'url_cta' => '#features',
            'aktif' => true,
        ];

        $this->post(route('admin.cms.hero-carousel.simpan'), $data)
            ->assertRedirect();

        $slide = SlideHero::firstOrFail();

        $this->put(route('admin.cms.hero-carousel.perbarui', $slide), [
            ...$data,
            'judul' => 'Slide Audit Diubah',
        ])->assertRedirect();

        $this->delete(route('admin.cms.hero-carousel.hapus', $slide))
            ->assertRedirect();

        foreach (['hero_slide_created', 'hero_slide_updated', 'hero_slide_deleted'] as $event) {
            $this->assertDatabaseHas('activity_log', [
                'event' => $event,
                'subject_type' => SlideHero::class,
                'subject_id' => $slide->id,
            ]);
        }

        $updatedActivity = Activity::query()
            ->where('event', 'hero_slide_updated')
            ->where('subject_id', $slide->id)
            ->firstOrFail();

        $this->assertContains('judul', $updatedActivity->properties->get('changed_fields'));
        $this->assertNotContains('updated_at', $updatedActivity->properties->get('changed_fields'));
    }

    public function test_reorder_faq_dicatat_dengan_daftar_id_baru(): void
    {
        $this->masukSebagaiAdmin();

        $faq = collect([
            Faq::create([
                'pertanyaan' => 'Pertanyaan pertama',
                'jawaban' => 'Jawaban pertama',
                'urutan' => 1,
                'aktif' => true,
            ]),
            Faq::create([
                'pertanyaan' => 'Pertanyaan kedua',
                'jawaban' => 'Jawaban kedua',
                'urutan' => 2,
                'aktif' => true,
            ]),
        ]);
        $idBerurutan = $faq->pluck('id')->reverse()->values()->all();

        $this->post(route('admin.cms.faq.urutkan'), [
            'faq' => $idBerurutan,
        ])->assertRedirect();

        $activity = Activity::query()
            ->where('event', 'faq_reordered')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($idBerurutan, $activity->properties->get('id_berurutan'));
    }

    public function test_update_konten_singleton_dicatat_tanpa_menyimpan_isinya(): void
    {
        $this->masukSebagaiAdmin();

        TentangKami::create([
            'judul' => 'Tentang Lama',
            'deskripsi' => 'Deskripsi lama',
            'aktif' => true,
        ]);
        VisiMisi::create([
            'visi' => 'Visi lama',
            'misi' => ['Misi lama'],
            'aktif' => true,
        ]);

        $this->put(route('admin.cms.tentang.perbarui'), [
            'judul' => 'Tentang Baru',
            'nama' => 'Universitas PGRI Yogyakarta',
            'deskripsi' => 'Deskripsi baru yang tidak boleh masuk log.',
            'aktif' => true,
        ])->assertRedirect();

        $this->put(route('admin.cms.visi-misi.perbarui'), [
            'visi' => 'Visi baru yang tidak boleh masuk log.',
            'misi' => ['Misi baru'],
            'aktif' => true,
        ])->assertRedirect();

        $dataKontak = [
            'alamat' => 'Alamat baru',
            'telepon' => null,
            'email' => null,
            'jam_operasional' => null,
            'maps_url' => null,
            'maps_embed_url' => null,
            'sosial_media' => [],
            'aktif' => true,
        ];

        $this->put(route('admin.cms.kontak.perbarui'), [
            ...$dataKontak,
            'alamat' => 'Alamat lama',
        ])->assertRedirect();
        $this->put(route('admin.cms.kontak.perbarui'), $dataKontak)
            ->assertRedirect();

        foreach (['tentang_updated', 'visi_misi_updated', 'kontak_updated'] as $event) {
            $this->assertDatabaseHas('activity_log', ['event' => $event]);
        }

        $tentangActivity = Activity::query()
            ->where('event', 'tentang_updated')
            ->latest('id')
            ->firstOrFail();
        $visiMisiActivity = Activity::query()
            ->where('event', 'visi_misi_updated')
            ->latest('id')
            ->firstOrFail();

        $this->assertArrayNotHasKey('deskripsi', $tentangActivity->properties->toArray());
        $this->assertArrayNotHasKey('visi', $visiMisiActivity->properties->toArray());
    }

    public function test_pesan_kontak_masuk_dan_dibaca_dicatat_tanpa_data_privasi(): void
    {
        $this->post(route('kontak.kirim'), [
            'nama' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'subjek' => SubjekPesanKontak::INFORMASI_PROGRAM_TES->value,
            'pesan' => 'Isi pesan yang tidak boleh masuk activity log.',
        ])->assertRedirect();

        $pesan = PesanKontak::firstOrFail();

        $createdActivity = Activity::query()
            ->where('event', 'pesan_kontak_created')
            ->where('subject_id', $pesan->id)
            ->firstOrFail();

        $this->assertArrayNotHasKey('email', $createdActivity->properties->toArray());
        $this->assertArrayNotHasKey('pesan', $createdActivity->properties->toArray());
        $this->assertArrayNotHasKey('ip_address', $createdActivity->properties->toArray());
        $this->assertArrayNotHasKey('user_agent', $createdActivity->properties->toArray());

        $this->masukSebagaiAdmin();

        $this->patch(route('admin.cms.pesan-kontak.baca', $pesan))
            ->assertRedirect();

        $this->assertDatabaseHas('activity_log', [
            'event' => 'pesan_kontak_read',
            'subject_type' => PesanKontak::class,
            'subject_id' => $pesan->id,
        ]);
    }
}
