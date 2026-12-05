<?php

namespace Database\Seeders;

use App\Models\Kontak;
use Illuminate\Database\Seeder;

class KontakSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'alamat' => 'Gedung A Lantai 1, UPT Pusat Bahasa, Kampus 1 Universitas PGRI Yogyakarta, Jl. PGRI I No. 117, Sonosewu, Bantul, D.I. Yogyakarta 55182',
            'telepon' => '+62 813-2581-5705',
            'email' => 'languagecenter@upy.ac.id',
            'jam_operasional' => 'Senin–Jumat, 08.00–16.00 WIB',
            'maps_url' => 'https://www.google.com/maps/search/?api=1&query=Universitas%20PGRI%20Yogyakarta',
            'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3952.8442607042975!2d110.33840761151558!3d-7.806306477468923!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7a57fac27e70db%3A0x6ac4a4807ca11460!2sUniversitas%20PGRI%20Yogyakarta!5e0!3m2!1sen!2sid!4v1796476807602!5m2!1sen!2sid',
            'sosial_media' => [
                [
                    'platform' => 'instagram',
                    'url' => 'https://www.instagram.com/pusatbahasa_upy/',
                ],
                [
                    'platform' => 'youtube',
                    'url' => 'https://youtube.com/c/upyTV-media',
                ],
                [
                    'platform' => 'website',
                    'url' => 'https://languagecenter.upy.ac.id/',
                ],
            ],
            'aktif' => true,
        ];

        $kontak = Kontak::query()->first();

        if ($kontak === null) {
            Kontak::query()->create($data);

            return;
        }

        $kontak->update($data);
    }
}
