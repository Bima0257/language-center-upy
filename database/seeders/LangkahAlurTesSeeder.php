<?php

namespace Database\Seeders;

use App\Models\LangkahAlurTes;
use Illuminate\Database\Seeder;

class LangkahAlurTesSeeder extends Seeder
{
    public function run(): void
    {
        $langkah = [
            [
                'judul' => 'Daftar dan Lengkapi Profil',
                'deskripsi' => 'Buat akun UPY Language Test, verifikasi identitas, dan lengkapi data profil yang diperlukan.',
                'urutan' => 1,
            ],
            [
                'judul' => 'Pilih Program Tes',
                'deskripsi' => 'Tentukan program tes yang sesuai dengan kebutuhan akademik atau profesional Anda.',
                'urutan' => 2,
            ],
            [
                'judul' => 'Ikuti Tes',
                'deskripsi' => 'Kerjakan tes sesuai jadwal yang dipilih dengan pengalaman ujian yang terstruktur.',
                'urutan' => 3,
            ],
            [
                'judul' => 'Lihat Hasil dan Sertifikat',
                'deskripsi' => 'Akses hasil tes dan unduh sertifikat melalui dasbor peserta.',
                'urutan' => 4,
            ],
        ];

        foreach ($langkah as $item) {
            LangkahAlurTes::updateOrCreate(
                ['judul' => $item['judul']],
                [...$item, 'aktif' => true],
            );
        }
    }
}
