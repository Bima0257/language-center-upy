<?php

namespace Tests\Unit\Penilaian;

use App\Modules\Penilaian\Services\LayananValidasiInterpretasiSkor;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LayananValidasiInterpretasiSkorTest extends TestCase
{
    private LayananValidasiInterpretasiSkor $validasi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validasi = new LayananValidasiInterpretasiSkor;
    }

    public function test_rentang_berurutan_dan_menutup_total_diterima(): void
    {
        $this->validasi->pastikanValid(
            [
                ['skor_minimum' => 200, 'skor_maksimum' => 299],
                ['skor_minimum' => 300, 'skor_maksimum' => 400],
            ],
            200,
            400,
            true,
        );

        $this->assertTrue(true);
    }

    public function test_rentang_overlap_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        $this->validasi->pastikanValid([
            ['skor_minimum' => 200, 'skor_maksimum' => 300],
            ['skor_minimum' => 300, 'skor_maksimum' => 400],
        ]);
    }

    public function test_rentang_dengan_gap_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        $this->validasi->pastikanValid([
            ['skor_minimum' => 200, 'skor_maksimum' => 299],
            ['skor_minimum' => 301, 'skor_maksimum' => 400],
        ]);
    }

    public function test_rentang_tidak_menutup_total_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        $this->validasi->pastikanValid(
            [
                ['skor_minimum' => 200, 'skor_maksimum' => 299],
                ['skor_minimum' => 300, 'skor_maksimum' => 399],
            ],
            200,
            400,
            true,
        );
    }
}
