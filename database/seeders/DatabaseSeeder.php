<?php

namespace Database\Seeders;

use App\Models\Fakultas;
use App\Models\Pengguna;
use App\Models\ProfilPeserta;
use App\Models\ProgramStudi;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const FOTO_PESERTA = 'photos/demo-peserta.png';

    private const FOTO_DOSEN = 'photos/demo-dosen.png';

    private const KTM_PESERTA = 'ktm/demo-peserta.png';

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
    }

    private function buatPengguna(): void
    {
        $superadmin = $this->buatAkun(
            'superadmin@ept.test',
            'Super Admin',
            'superadmin',
        );

        $admin = $this->buatAkun(
            'admin@ept.test',
            'Admin Akademik',
            'admin',
        );

        $mahasiswa = $this->buatAkun(
            'peserta@ept.test',
            'Peserta Demo',
            'peserta',
        );

        $fkip = Fakultas::where('kode', 'FKIP')->first();
        $pbi = ProgramStudi::where('kode', 'PBI')->first();

        if ($fkip === null || $pbi === null) {
            return;
        }

        $this->simpanDokumenDemo();
        $mahasiswa->update(['foto' => self::FOTO_PESERTA]);

        ProfilPeserta::updateOrCreate(
            ['pengguna_id' => $mahasiswa->id],
            [
                'jenis_peserta' => 'mahasiswa',
                'nomor_identitas' => '2200010001',
                'lokasi_ktm' => self::KTM_PESERTA,
                'fakultas_id' => $fkip->id,
                'program_studi_id' => $pbi->id,
                'tahun_mulai' => 2022,
            ],
        );
        $mahasiswa->programStudis()->sync([$pbi->id]);

        $dosen = $this->buatAkun(
            'dosen@ept.test',
            'Dosen Demo',
            'peserta',
        );

        $dosen->update(['foto' => self::FOTO_DOSEN]);

        ProfilPeserta::updateOrCreate(
            ['pengguna_id' => $dosen->id],
            [
                'jenis_peserta' => 'dosen',
                'nomor_identitas' => '2200010002',
                'fakultas_id' => $fkip->id,
                'program_studi_id' => $pbi->id,
                'tahun_mulai' => null,
            ],
        );
        $dosen->programStudis()->sync([$pbi->id]);
    }

    private function simpanDokumenDemo(): void
    {
        $gambar = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=',
        );

        Storage::disk('public')->put(self::FOTO_PESERTA, $gambar);
        Storage::disk('public')->put(self::FOTO_DOSEN, $gambar);
        Storage::disk('local')->put(self::KTM_PESERTA, $gambar);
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
