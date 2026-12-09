<?php

namespace Database\Seeders;

use App\Models\Fakultas;
use App\Models\Pengguna;
use App\Models\ProfilPeserta;
use App\Models\ProgramStudi;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(DataIndukSeeder::class);
        $this->call(KebijakanMateriSoalSeeder::class);

        $this->call(HeroSlideSeeder::class);
        $this->call(LangkahAlurTesSeeder::class);
        $this->call(KeunggulanPlatformSeeder::class);
        $this->call(TentangKamiSeeder::class);
        $this->call(TentangPoinSeeder::class);
        $this->call(VisiMisiSeeder::class);
        $this->call(FaqSeeder::class);
        $this->call(KontakSeeder::class);

        $this->buatPengguna();

        $this->call(SoalEptSeeder::class);

        if (! app()->environment('production')) {
            $this->call(UjianSeeder::class);
        }
    }

    private function buatPengguna(): void
    {
        $superadmin = $this->buatAkun(
            'superadmin@toefl.test',
            'Super Admin',
            'superadmin',
        );

        $admin = $this->buatAkun(
            'admin@toefl.test',
            'Admin Akademik',
            'admin',
        );

        $mahasiswa = $this->buatAkun(
            'peserta@toefl.test',
            'Peserta Demo',
            'peserta',
        );

        $fkip = Fakultas::where('kode', 'FKIP')->first();
        $pbi = ProgramStudi::where('kode', 'PBI')->first();

        if ($fkip === null || $pbi === null) {
            return;
        }

        ProfilPeserta::updateOrCreate(
            ['pengguna_id' => $mahasiswa->id],
            [
                'jenis_peserta' => 'mahasiswa',
                'nomor_identitas' => '2200010001',
                'institusi' => null,
                'fakultas_id' => $fkip->id,
                'program_studi_id' => $pbi->id,
                'tahun_mulai' => 2022,
            ],
        );
        $mahasiswa->programStudis()->sync([$pbi->id]);

        $dosen = $this->buatAkun(
            'dosen@toefl.test',
            'Dosen Demo',
            'peserta',
        );

        ProfilPeserta::updateOrCreate(
            ['pengguna_id' => $dosen->id],
            [
                'jenis_peserta' => 'dosen',
                'nomor_identitas' => '2200010002',
                'institusi' => null,
                'fakultas_id' => $fkip->id,
                'program_studi_id' => $pbi->id,
                'tahun_mulai' => null,
            ],
        );
        $dosen->programStudis()->sync([$pbi->id]);

        $umum = $this->buatAkun(
            'umum@toefl.test',
            'Peserta Umum Demo',
            'peserta',
        );

        ProfilPeserta::updateOrCreate(
            ['pengguna_id' => $umum->id],
            [
                'jenis_peserta' => 'umum',
                'nomor_identitas' => 'NIK-3400000000000001',
                'institusi' => 'Masyarakat Umum',
                'fakultas_id' => null,
                'program_studi_id' => null,
                'tahun_mulai' => null,
            ],
        );
        $umum->programStudis()->sync([]);
    }

    private function buatAkun(string $email, string $nama, string $role): Pengguna
    {
        $pengguna = Pengguna::updateOrCreate(
            ['email' => $email],
            [
                'name' => $nama,
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'aktif' => true,
            ],
        );

        $pengguna->syncRoles([$role]);

        return $pengguna;
    }
}
