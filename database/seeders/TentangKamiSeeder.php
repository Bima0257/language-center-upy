<?php

namespace Database\Seeders;

use App\Models\TentangKami;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class TentangKamiSeeder extends Seeder
{
    private const GAMBAR_PATH = 'tentang-kami/upy-kampus.png';

    public function run(): void
    {
        $sumberGambar = public_path('assets/image/illustration/hero.png');
        $gambar = null;

        if (is_file($sumberGambar)) {
            $tersimpan = Storage::disk('public')->put(
                self::GAMBAR_PATH,
                file_get_contents($sumberGambar),
            );

            if ($tersimpan) {
                $gambar = self::GAMBAR_PATH;
            }
        }

        $data = [
            'judul' => 'Tentang UPY Language Test',
            'nama' => 'Universitas PGRI Yogyakarta',
            'deskripsi' => 'UPY Language Test adalah platform pengujian bahasa Inggris yang dirancang untuk kebutuhan akademik dan profesional. Kami menghadirkan pengalaman tes yang terstruktur, hasil yang mudah diakses, dan sertifikat yang dapat digunakan untuk mendukung studi maupun karier.',
            'gambar' => $gambar,
            'aktif' => true,
        ];

        $tentang = TentangKami::query()->first();

        if ($tentang === null) {
            TentangKami::query()->create($data);

            return;
        }

        if ($gambar === null) {
            unset($data['gambar']);
        }

        $tentang->update($data);
    }
}
