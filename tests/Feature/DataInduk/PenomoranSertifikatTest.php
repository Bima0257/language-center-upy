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

    public function test_format_bawaan_menghasilkan_nomor_empat_digit(): void
    {
        Pengaturan::where('kunci', 'certificate_number_format')->delete();

        $nomor = $this->layanan()->buat(
            $this->programTesEpt(),
            Carbon::create(2026, 11, 30),
        );

        $this->assertSame('0001/EPT-S1/PB.UPY/XI/2026', $nomor);
    }

    public function test_nomor_berlanjut_saat_format_diubah(): void
    {
        $programTes = $this->programTesEpt();
        $tanggal = Carbon::create(2026, 5, 10);

        Pengaturan::atur('certificate_number_format', '{nomor}/A/{tahun}');
        $nomorPertama = $this->layanan()->buat($programTes, $tanggal);

        Pengaturan::atur('certificate_number_format', '{nomor}/B/{tahun}');
        $nomorKedua = $this->layanan()->buat($programTes, $tanggal->copy());

        $this->assertSame('0001/A/2026', $nomorPertama);
        $this->assertSame('0002/B/2026', $nomorKedua);
    }

    public function test_nomor_reset_pada_tahun_berikutnya(): void
    {
        $programTes = $this->programTesEpt();

        Pengaturan::atur('certificate_number_format', '{nomor}/{tahun}');

        $this->assertSame(
            '0001/2026',
            $this->layanan()->buat($programTes, Carbon::create(2026, 12, 31)),
        );
        $this->assertSame(
            '0002/2026',
            $this->layanan()->buat($programTes, Carbon::create(2026, 12, 31)),
        );
        $this->assertSame(
            '0001/2027',
            $this->layanan()->buat($programTes, Carbon::create(2027, 1, 1)),
        );
    }

    public function test_nama_program_panjang_tetap_menghasilkan_nomor_maksimal_lima_puluh_karakter(): void
    {
        $programTes = ProgramTes::create([
            'kode' => 'LNG',
            'nama' => 'Program Tes Dengan Nama Yang Sangat Panjang Sekali '.uniqid(),
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);

        Pengaturan::atur(
            'certificate_number_format',
            '{nomor}/{program}-S1/PB.UPY/{bulan_romawi}/{tahun}',
        );

        $nomor = $this->layanan()->buat($programTes, Carbon::create(2026, 3, 15));

        $this->assertLessThanOrEqual(50, strlen($nomor));
        $this->assertStringContainsString('LNG', $nomor);
    }

    public function test_placeholder_program_kode_dan_bulan_dirender(): void
    {
        $programTes = $this->programTesEpt();

        Pengaturan::atur(
            'certificate_number_format',
            '{nomor}-{kode_program}-{program}-{bulan}-{bulan_romawi}-{tahun}',
        );

        $nomor = $this->layanan()->buat($programTes, Carbon::create(2026, 3, 15));

        $this->assertSame(
            '0001-'.$programTes->kode.'-EPT-03-III-2026',
            $nomor,
        );
    }
}
