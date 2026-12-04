<?php

namespace Database\Seeders;

use App\Enums\StatusSesi;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Modules\DataInduk\Actions\TerbitkanSertifikat;
use Illuminate\Database\Seeder;

class SertifikatTestingSeeder extends Seeder
{
    public function run(): void
    {
        $peserta = Pengguna::where('email', 'demo-peserta@toefl.test')->first();

        if ($peserta === null) {
            $this->command->warn('SertifikatTestingSeeder: jalankan UjianSeeder terlebih dahulu.');

            return;
        }

        $sesi = SesiUjian::query()
            ->where('pengguna_id', $peserta->id)
            ->where('status', StatusSesi::SUBMITTED)
            ->where('lulus', true)
            ->latest('diserahkan_pada')
            ->first();

        if ($sesi === null) {
            $this->command->warn('SertifikatTestingSeeder: tidak ada sesi submitted lulus untuk demo-peserta.');

            return;
        }

        if ($sesi->sertifikat()->exists()) {
            $sertifikat = $sesi->sertifikat;

            $this->command->info("SertifikatTestingSeeder: sertifikat sudah ada ({$sertifikat->nomor_sertifikat}).");

            return;
        }

        $sertifikat = app(TerbitkanSertifikat::class)->executeManual($sesi);

        $this->command->info('SertifikatTestingSeeder: sertifikat demo berhasil diterbitkan.');
        $this->command->info("Nomor: {$sertifikat->nomor_sertifikat}");
        $this->command->info("Berlaku hingga: {$sertifikat->berlaku_hingga->toDateString()}");
        $this->command->info('Verifikasi: /verifikasi-sertifikat/'.$sertifikat->verifikasi_token);
    }
}
