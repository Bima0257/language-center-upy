<?php

namespace Database\Seeders;

use App\Models\SlideHero;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class HeroSlideSeeder extends Seeder
{
    private const IMAGE_PATH = 'hero-slides/upy-kampus.png';

    public function run(): void
    {
        $sumberGambar = public_path('assets/image/illustration/hero.png');

        if (! is_file($sumberGambar)) {
            throw new \RuntimeException('Gambar dummy hero tidak ditemukan: '.$sumberGambar);
        }

        $gambarTersimpan = Storage::disk('public')->put(
            self::IMAGE_PATH,
            file_get_contents($sumberGambar),
        );

        if (! $gambarTersimpan) {
            throw new \RuntimeException('Gagal menyimpan gambar dummy hero.');
        }

        $slides = [
            [
                'judul' => 'Persiapkan Diri untuk Ujian Bahasa Inggris',
                'subjudul' => 'Latih kemampuan membaca, mendengar, berbicara, dan menulis dengan materi yang terstruktur.',
                'teks_alternatif' => 'Gedung UPY Language Center',
                'label_cta' => 'Mulai Belajar',
                'url_cta' => '/register',
                'urutan' => 1,
                'aktif' => true,
            ],
            [
                'judul' => 'Latihan Terarah, Skor Lebih Terukur',
                'subjudul' => 'Kerjakan try out dan ujian resmi dengan pengalaman yang menyerupai tes sebenarnya.',
                'teks_alternatif' => 'Gedung UPY Language Center',
                'label_cta' => 'Jelajahi Fitur',
                'url_cta' => '#features',
                'urutan' => 2,
                'aktif' => true,
            ],
            [
                'judul' => 'Pantau Perkembangan Kemampuanmu',
                'subjudul' => 'Lihat riwayat, skor, dan sertifikat dalam satu dasbor yang mudah digunakan.',
                'teks_alternatif' => 'Gedung UPY Language Center',
                'label_cta' => 'Masuk ke Dasbor',
                'url_cta' => '/login',
                'urutan' => 3,
                'aktif' => true,
            ],
        ];

        foreach ($slides as $slide) {
            SlideHero::updateOrCreate(
                ['judul' => $slide['judul']],
                [...$slide, 'gambar' => self::IMAGE_PATH],
            );
        }
    }
}
