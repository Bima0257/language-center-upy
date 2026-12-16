<?php

namespace Database\Seeders;

use App\Enums\JenisPeserta;
use App\Models\Pengguna;
use App\Models\ProfilPeserta;
use App\Models\ProgramStudi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class PesertaAngkatanTestingSeeder extends Seeder
{
    private const TAHUN_ANGKATAN = 2024;

    private const KODE_PRODI = 'PBI';

    private const PREFIKS_NIM = '240001';

    private const FOTO_PATH = 'photos/peserta-pbi-2024.png';

    private const KTM_PATH = 'ktm/peserta-pbi-2024.png';

    /**
     * @var array<int, array{nama: string, email: string}>
     */
    private const PESERTA = [
        ['nama' => 'Ayu Lestari', 'email' => 'ayulestari07@gmail.com'],
        ['nama' => 'Bagas Pratama', 'email' => 'bagaspratama21@gmail.com'],
        ['nama' => 'Citra Dewi', 'email' => 'citradewi88@gmail.com'],
        ['nama' => 'Dimas Saputra', 'email' => 'dimassaputradms@gmail.com'],
        ['nama' => 'Eka Putri', 'email' => 'ekaputri05@gmail.com'],
        ['nama' => 'Fajar Nugroho', 'email' => 'fajarnugrohofn@gmail.com'],
        ['nama' => 'Gita Maharani', 'email' => 'gitamaharani14@gmail.com'],
        ['nama' => 'Hendra Wijaya', 'email' => 'hendrawijayahw@gmail.com'],
        ['nama' => 'Intan Permata', 'email' => 'intanpermata09@gmail.com'],
        ['nama' => 'Joko Susilo', 'email' => 'jokosusilojs@gmail.com'],
        ['nama' => 'Kartika Sari', 'email' => 'kartikasari23@gmail.com'],
        ['nama' => 'Lukman Hakim', 'email' => 'lukmanhakimlh@gmail.com'],
        ['nama' => 'Maya Anggraini', 'email' => 'mayaanggraini12@gmail.com'],
        ['nama' => 'Naufal Ramadhan', 'email' => 'naufalramadhannr@gmail.com'],
        ['nama' => 'Olivia Rahmawati', 'email' => 'oliviarahmawati15@gmail.com'],
        ['nama' => 'Putra Mahendra', 'email' => 'putramahendrapm@gmail.com'],
        ['nama' => 'Qori Amalia', 'email' => 'qoriamaliaqa@gmail.com'],
        ['nama' => 'Rizky Pratama', 'email' => 'rizkypratama18@gmail.com'],
        ['nama' => 'Siti Rahmawati', 'email' => 'sitirahmawati19@gmail.com'],
        ['nama' => 'Taufik Hidayatullah', 'email' => 'taufikhidayatullahth@gmail.com'],
        ['nama' => 'Umi Kalsum', 'email' => 'umikalsum21@gmail.com'],
        ['nama' => 'Vina Oktaviani', 'email' => 'vinaoktaviani22@gmail.com'],
        ['nama' => 'Wahyu Setiawan', 'email' => 'wahyusetiawanws@gmail.com'],
        ['nama' => 'Yulia Sari', 'email' => 'yuliasari24@gmail.com'],
        ['nama' => 'Zainal Abidin', 'email' => 'zainalabidinza@gmail.com'],
        ['nama' => 'Arif Budiman', 'email' => 'arifbudiman26@gmail.com'],
        ['nama' => 'Bella Safitri', 'email' => 'bellasafitribs@gmail.com'],
        ['nama' => 'Candra Kusuma', 'email' => 'candrakusumack@gmail.com'],
        ['nama' => 'Diah Puspita', 'email' => 'diahpuspitadp@gmail.com'],
        ['nama' => 'Eko Prasetyo', 'email' => 'ekoprasetyo30@gmail.com'],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->warn('PesertaAngkatanTestingSeeder hanya untuk testing. Dibatalkan di production.');

            return;
        }

        $this->call(RoleSeeder::class);
        $this->call(DataIndukSeeder::class);

        $programStudi = ProgramStudi::query()
            ->where('kode', self::KODE_PRODI)
            ->with('fakultas')
            ->firstOrFail();

        $this->buatDokumenPlaceholder();

        foreach (self::PESERTA as $index => $dataPeserta) {
            $nomor = $index + 1;
            $nim = self::PREFIKS_NIM.str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);
            $nama = $dataPeserta['nama'];
            $email = $dataPeserta['email'];

            $profilLama = ProfilPeserta::query()
                ->where('nomor_identitas', $nim)
                ->with('pengguna')
                ->first();

            if ($profilLama?->pengguna !== null) {
                $peserta = $profilLama->pengguna;
                $peserta->update([
                    'name' => $nama,
                    'email' => $email,
                    'password' => bcrypt('password'),
                    'email_verified_at' => now(),
                    'aktif' => true,
                ]);
            } else {
                $peserta = Pengguna::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $nama,
                        'password' => bcrypt('password'),
                        'email_verified_at' => now(),
                        'aktif' => true,
                    ],
                );
            }

            $peserta->syncRoles(['peserta']);
            $peserta->update(['foto' => self::FOTO_PATH]);

            ProfilPeserta::updateOrCreate(
                ['pengguna_id' => $peserta->id],
                [
                    'jenis_peserta' => JenisPeserta::MAHASISWA->value,
                    'nomor_identitas' => $nim,
                    'lokasi_ktm' => self::KTM_PATH,
                    'fakultas_id' => $programStudi->fakultas_id,
                    'program_studi_id' => $programStudi->id,
                    'tahun_mulai' => self::TAHUN_ANGKATAN,
                    'identitas_terkunci_pada' => null,
                ],
            );

            $peserta->programStudis()->sync([$programStudi->id]);
        }

        $this->command->info('PesertaAngkatanTestingSeeder selesai.');
        $this->command->info(
            'Peserta: '.count(self::PESERTA)
            .' | Prodi: '.$programStudi->nama
            .' | Fakultas: '.$programStudi->fakultas->nama
            .' | Angkatan: '.self::TAHUN_ANGKATAN,
        );
    }

    private function buatDokumenPlaceholder(): void
    {
        $binary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=',
        );

        Storage::disk('public')->put(self::FOTO_PATH, $binary);
        Storage::disk('local')->put(self::KTM_PATH, $binary);
    }
}
