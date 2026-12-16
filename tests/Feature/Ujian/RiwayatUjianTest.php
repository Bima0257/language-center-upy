<?php

namespace Tests\Feature\Ujian;

use App\Enums\StatusSesi;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RiwayatUjianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_peserta_tidak_dapat_mengakses_riwayat_pengerjaan_ujian(): void
    {
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        $this->assertFalse(Route::has('ujian.riwayat'));

        $this->actingAs($peserta)
            ->get('/ujian/riwayat')
            ->assertNotFound();
    }

    public function test_permission_riwayat_ujian_tidak_lagi_tersedia_untuk_peserta(): void
    {
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        $this->assertDatabaseMissing('permissions', [
            'route_name' => 'ujian.riwayat',
        ]);
        $this->assertFalse(
            $peserta->getAllPermissions()->pluck('name')->contains('ujian.riwayat'),
        );
    }

    public function test_dasbor_peserta_tidak_memuat_riwayat_sesi_terbaru(): void
    {
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        SesiUjian::create([
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => now(),
            'skor_total' => 500,
            'skor_total_maksimum' => 677,
            'lulus' => true,
        ]);

        $page = $this->actingAs($peserta)
            ->get('/dasbor')
            ->assertOk()
            ->inertiaPage();

        $this->assertArrayNotHasKey('sesiTerbaru', $page['props']);
    }
}
