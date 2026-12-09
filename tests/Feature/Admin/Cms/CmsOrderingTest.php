<?php

namespace Tests\Feature\Admin\Cms;

use App\Models\CmsUrutan;
use App\Models\Pengguna;
use App\Models\SlideHero;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsOrderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        SlideHero::query()->delete();
    }

    public function test_counter_urutan_menghasilkan_nilai_monoton(): void
    {
        $admin = Pengguna::where('email', 'admin@toefl.test')->firstOrFail();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $data = [
            'judul' => 'Slide Counter',
            'subjudul' => null,
            'teks_alternatif' => null,
            'label_cta' => null,
            'url_cta' => null,
            'aktif' => true,
        ];

        $this->post(route('admin.cms.hero-carousel.simpan'), $data)
            ->assertRedirect();
        $this->post(route('admin.cms.hero-carousel.simpan'), [
            ...$data,
            'judul' => 'Slide Counter Kedua',
        ])->assertRedirect();

        $this->assertSame([1, 2], SlideHero::query()->orderBy('urutan')->pluck('urutan')->all());
        $this->assertSame(
            2,
            CmsUrutan::query()->whereKey('slide_hero')->value('nilai_terakhir'),
        );
    }
}
