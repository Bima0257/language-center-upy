<?php

namespace Database\Seeders;

use App\Models\TentangKami;
use Illuminate\Database\Seeder;

class TentangPoinSeeder extends Seeder
{
    public function run(): void
    {
        $tentang = TentangKami::query()->first();

        if ($tentang === null) {
            $tentang = TentangKami::query()->create([
                'judul' => 'Tentang UPY Language Test',
                'deskripsi' => 'UPY Language Test adalah platform pengujian bahasa Inggris yang dirancang untuk kebutuhan akademik dan profesional.',
                'aktif' => true,
            ]);
        }

        $tentang->update([
            'poin' => [
                [
                    'judul' => 'Standar Validitas Internasional & Mitra Resmi ETS',
                    'deskripsi' => 'Mengacu pada standar pengujian internasional dan didukung kemitraan resmi dengan ETS untuk hasil yang kredibel.',
                ],
                [
                    'judul' => 'Penguatan Portofolio SKPI & Mobilitas Global',
                    'deskripsi' => 'Hasil tes dapat memperkuat portofolio SKPI serta mendukung peluang studi, beasiswa, dan mobilitas global.',
                ],
                [
                    'judul' => 'Layanan Civitas Akademika & Masyarakat Umum',
                    'deskripsi' => 'Melayani mahasiswa, dosen, tenaga kependidikan, dan masyarakat umum dengan proses pendaftaran yang mudah.',
                ],
            ],
        ]);
    }
}
