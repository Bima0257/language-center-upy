<?php

namespace Database\Seeders;

use App\Models\KeunggulanPlatform;
use Illuminate\Database\Seeder;

class KeunggulanPlatformSeeder extends Seeder
{
    public function run(): void
    {
        $keunggulan = [
            [
                'judul' => 'Tes Digital Terintegrasi',
                'deskripsi' => 'Pendaftaran, pelaksanaan tes, hasil, dan sertifikat dikelola dalam satu platform.',
                'ikon' => 'device-laptop',
                'urutan' => 1,
            ],
            [
                'judul' => 'Jadwal Fleksibel',
                'deskripsi' => 'Peserta dapat memilih jadwal tes yang tersedia sesuai kebutuhan akademik maupun profesional.',
                'ikon' => 'calendar',
                'urutan' => 2,
            ],
            [
                'judul' => 'Hasil Cepat & Sertifikat',
                'deskripsi' => 'Akses hasil tes dan unduh sertifikat secara praktis melalui dashboard peserta.',
                'ikon' => 'award',
                'urutan' => 3,
            ],
            [
                'judul' => 'Alur Mudah Dipahami',
                'deskripsi' => 'Setiap tahapan dibuat jelas, ringkas, dan ramah pengguna untuk pengalaman yang lebih nyaman.',
                'ikon' => 'list-check',
                'urutan' => 4,
            ],
        ];

        foreach ($keunggulan as $item) {
            KeunggulanPlatform::updateOrCreate(
                ['judul' => $item['judul']],
                [...$item, 'aktif' => true],
            );
        }
    }
}
