<?php

namespace Database\Seeders;

use App\Models\VisiMisi;
use Illuminate\Database\Seeder;

class VisiMisiSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'visi' => 'Menjadi pusat pengujian bahasa Inggris yang terpercaya dan berstandar internasional, yang mampu mendukung pengembangan kompetensi bahasa, penguatan portofolio akademik, serta mobilitas global civitas akademika dan masyarakat umum.',
            'misi' => [
                'Menyelenggarakan tes bahasa Inggris yang valid, reliabel, dan mengikuti standar internasional, dengan proses yang transparan serta hasil yang dapat dipertanggungjawabkan.',
                'Mendukung penguatan portofolio SKPI dan mobilitas global melalui layanan pengujian yang mudah diakses, terjadwal, dan terintegrasi dengan kebutuhan akademik maupun profesional.',
                'Memberikan layanan yang profesional dan inklusif bagi mahasiswa, dosen, tenaga kependidikan, serta masyarakat umum, dengan mengutamakan kenyamanan dan kejelasan informasi di setiap tahapan.',
            ],
            'aktif' => true,
        ];

        $visiMisi = VisiMisi::query()->first();

        if ($visiMisi === null) {
            VisiMisi::query()->create($data);

            return;
        }

        $visiMisi->update($data);
    }
}
