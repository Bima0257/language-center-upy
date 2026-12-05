<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faq = [
            [
                'pertanyaan' => 'Apa itu UPY Language Test?',
                'jawaban' => 'UPY Language Test adalah layanan tes bahasa yang membantu mengukur kemampuan bahasa Inggris untuk kebutuhan akademik maupun profesional.',
                'urutan' => 1,
            ],
            [
                'pertanyaan' => 'Bagaimana cara mendaftar tes?',
                'jawaban' => 'Buat akun, lengkapi profil, lalu pilih program tes dan jadwal yang tersedia melalui dasbor peserta.',
                'urutan' => 2,
            ],
            [
                'pertanyaan' => 'Program tes apa saja yang tersedia?',
                'jawaban' => 'Program tes yang tersedia dapat dilihat pada bagian Program Tes di halaman utama. Setiap program menampilkan section dan durasi pengerjaannya.',
                'urutan' => 3,
            ],
            [
                'pertanyaan' => 'Bagaimana cara melihat hasil dan sertifikat?',
                'jawaban' => 'Setelah tes selesai, hasil dan sertifikat dapat diakses melalui dasbor peserta.',
                'urutan' => 4,
            ],
        ];

        foreach ($faq as $item) {
            Faq::updateOrCreate(
                ['pertanyaan' => $item['pertanyaan']],
                [...$item, 'aktif' => true],
            );
        }
    }
}
