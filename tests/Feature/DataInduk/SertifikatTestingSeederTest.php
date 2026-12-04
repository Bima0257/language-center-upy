<?php

namespace Tests\Feature\DataInduk;

use App\Enums\StatusSertifikat;
use App\Enums\StatusSesi;
use App\Models\Pengguna;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use Database\Seeders\SertifikatTestingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SertifikatTestingSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_seeder_menerbitkan_sertifikat_untuk_sesi_demo_yang_lulus(): void
    {
        $this->seed(SertifikatTestingSeeder::class);

        $peserta = Pengguna::where('email', 'demo-peserta@toefl.test')->firstOrFail();
        $sesi = SesiUjian::where('pengguna_id', $peserta->id)
            ->where('status', StatusSesi::SUBMITTED)
            ->where('lulus', true)
            ->firstOrFail();

        $sertifikat = Sertifikat::where('sesi_ujian_id', $sesi->id)->firstOrFail();

        $this->assertSame(StatusSertifikat::AKTIF, $sertifikat->status);
        $this->assertSame(64, strlen($sertifikat->verifikasi_token));
        $this->assertTrue($sertifikat->berlaku_hingga->isFuture());
    }

    public function test_seeder_tidak_membuat_sertifikat_ganda_saat_dijalankan_ulang(): void
    {
        $this->seed(SertifikatTestingSeeder::class);
        $jumlahSertifikat = Sertifikat::count();

        $this->seed(SertifikatTestingSeeder::class);

        $this->assertSame($jumlahSertifikat, Sertifikat::count());
        $this->assertSame(1, Sertifikat::count());
    }
}
