<?php

namespace Tests\Feature\DataInduk;

use App\Models\Pengaturan;
use App\Models\ProgramTes;
use App\Modules\DataInduk\Services\LayananNomorSertifikat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PenomoranSertifikatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function layanan(): LayananNomorSertifikat
    {
        return app(LayananNomorSertifikat::class);
    }

    private function programTesEpt(): ProgramTes
    {
        return ProgramTes::where('nama', 'EPT')->firstOrFail();
    }

    public function test_nomor_sertifikat_memakai_format_tetap(): void
    {
        $nomor = $this->layanan()->buat(
            $this->programTesEpt(),
            Carbon::create(2026, 11, 30),
        );

        $this->assertSame('0001/EPT/PB.UPY/XI/2026', $nomor);
    }

    public function test_nomor_berlanjut_untuk_penerbitan_berikutnya(): void
    {
        $programTes = $this->programTesEpt();
        $tanggal = Carbon::create(2026, 5, 10);

        $this->assertSame(
            '0001/EPT/PB.UPY/V/2026',
            $this->layanan()->buat($programTes, $tanggal),
        );
        $this->assertSame(
            '0002/EPT/PB.UPY/V/2026',
            $this->layanan()->buat($programTes, $tanggal->copy()),
        );
    }

    public function test_nomor_reset_pada_tahun_berikutnya(): void
    {
        $programTes = $this->programTesEpt();

        $this->assertSame(
            '0001/EPT/PB.UPY/XII/2026',
            $this->layanan()->buat($programTes, Carbon::create(2026, 12, 31)),
        );
        $this->assertSame(
            '0002/EPT/PB.UPY/XII/2026',
            $this->layanan()->buat($programTes, Carbon::create(2026, 12, 31)),
        );
        $this->assertSame(
            '0001/EPT/PB.UPY/I/2027',
            $this->layanan()->buat($programTes, Carbon::create(2027, 1, 1)),
        );
    }

    public function test_nama_program_panjang_memakai_kode_dan_tetap_di_bawah_lima_puluh_karakter(): void
    {
        $programTes = ProgramTes::create([
            'kode' => 'LNG',
            'nama' => 'Program Tes Dengan Nama Yang Sangat Panjang Sekali '.uniqid(),
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);

        $nomor = $this->layanan()->buat($programTes, Carbon::create(2026, 3, 15));

        $this->assertLessThanOrEqual(50, strlen($nomor));
        $this->assertStringContainsString('LNG', $nomor);
    }

    public function test_pengaturan_format_lama_tidak_lagi_memengaruhi_nomor(): void
    {
        Pengaturan::atur('certificate_number_format', '{nomor}/UJI/{tahun}');

        $nomor = $this->layanan()->buat(
            $this->programTesEpt(),
            Carbon::create(2026, 11, 30),
        );

        $this->assertSame('0001/EPT/PB.UPY/XI/2026', $nomor);
    }
}
