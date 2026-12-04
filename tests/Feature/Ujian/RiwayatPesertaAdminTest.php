<?php

namespace Tests\Feature\Ujian;

use App\Enums\StatusSesi;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RiwayatPesertaAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagai(string $peran): Pengguna
    {
        $pengguna = Pengguna::where('email', $peran.'@toefl.test')->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    private function buatSesi(
        Pengguna $pengguna,
        Ujian $ujian,
        StatusSesi $status,
        float $skor = 300.0,
    ): SesiUjian {
        return SesiUjian::create([
            'ujian_id' => $ujian->id,
            'pengguna_id' => $pengguna->id,
            'status' => $status,
            'diserahkan_pada' => $status === StatusSesi::SUBMITTED ? now() : null,
            'dihentikan_pada' => $status === StatusSesi::TERMINATED ? now() : null,
            'skor_total' => $skor,
            'skor_total_maksimum' => 400.0,
            'lulus' => true,
            'tingkat_cefr' => 'B1',
            'label_tingkat' => 'Competent',
        ]);
    }

    public function test_admin_mendapatkan_riwayat_peserta_dikelompokkan_per_ujian(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $ujianA = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();
        $ujianB = Ujian::where('judul', 'Ujian Resmi EPT')->firstOrFail();

        $this->buatSesi($peserta, $ujianA, StatusSesi::SUBMITTED, 300.0);
        $this->buatSesi($peserta, $ujianA, StatusSesi::TERMINATED, 280.0);
        $this->buatSesi($peserta, $ujianB, StatusSesi::SUBMITTED, 320.0);
        $this->buatSesi($peserta, $ujianA, StatusSesi::IN_PROGRESS, 0.0);

        $response = $this->getJson(route('admin.pendaftaran-ujian.riwayat-peserta', $peserta))
            ->assertOk();

        $data = $response->json();
        $groups = collect($data['groups']);

        $this->assertSame($peserta->id, $data['pengguna']['id']);
        $this->assertCount(2, $groups);

        $groupA = $groups->firstWhere('ujian_id', $ujianA->id);
        $groupB = $groups->firstWhere('ujian_id', $ujianB->id);

        $this->assertNotNull($groupA);
        $this->assertNotNull($groupB);
        $this->assertSame(2, $groupA['jumlah_percobaan']);
        $this->assertCount(2, $groupA['sesi']);
        $this->assertSame(1, $groupB['jumlah_percobaan']);
        $this->assertSame('tryout', $groupA['mode']);
    }

    public function test_peserta_tidak_dapat_mengakses_riwayat_peserta_lain(): void
    {
        $peserta = $this->masukSebagai('peserta');
        $pesertaLain = Pengguna::where('email', 'demo-peserta@toefl.test')->firstOrFail();

        $this->getJson(route('admin.pendaftaran-ujian.riwayat-peserta', $pesertaLain))
            ->assertForbidden();

        $this->getJson(route('admin.pendaftaran-ujian.riwayat-peserta', $peserta))
            ->assertForbidden();
    }

    public function test_pengguna_tidak_ditemukan_menghasilkan_404(): void
    {
        $this->masukSebagai('admin');

        $this->getJson(route('admin.pendaftaran-ujian.riwayat-peserta', Str::uuid()))
            ->assertNotFound();
    }
}
