<?php

namespace Tests\Unit\Support;

use App\Support\BatasUnggahan;
use Tests\TestCase;

class BatasUnggahanTest extends TestCase
{
    public function test_bytes_dari_ini_mengurai_satuan_php(): void
    {
        $this->assertSame(2 * 1024 * 1024, BatasUnggahan::bytesDariIni('2M'));
        $this->assertSame(64 * 1024 * 1024, BatasUnggahan::bytesDariIni('64M'));
        $this->assertSame(1024 * 1024 * 1024, BatasUnggahan::bytesDariIni('1G'));
        $this->assertSame(512 * 1024, BatasUnggahan::bytesDariIni('512K'));
        $this->assertSame(1024, BatasUnggahan::bytesDariIni('1024'));
        $this->assertSame(3 * 1024 * 1024, BatasUnggahan::bytesDariIni('3m'));
    }

    public function test_bytes_dari_ini_menganggap_unlimited(): void
    {
        $this->assertSame(PHP_INT_MAX, BatasUnggahan::bytesDariIni('-1'));
        $this->assertSame(PHP_INT_MAX, BatasUnggahan::bytesDariIni('0'));
        $this->assertSame(PHP_INT_MAX, BatasUnggahan::bytesDariIni(''));
        $this->assertSame(PHP_INT_MAX, BatasUnggahan::bytesDariIni(false));
    }

    public function test_batas_efektif_memakai_nilai_terkecil(): void
    {
        $this->assertSame(2048, BatasUnggahan::batasEfektifKb(
            10240,
            2 * 1024 * 1024,
            8 * 1024 * 1024,
        ));
        $this->assertSame(10240, BatasUnggahan::batasEfektifKb(
            10240,
            64 * 1024 * 1024,
            64 * 1024 * 1024,
        ));
        $this->assertSame(4096, BatasUnggahan::batasEfektifKb(
            10240,
            64 * 1024 * 1024,
            4 * 1024 * 1024,
        ));
        $this->assertSame(51200, BatasUnggahan::batasEfektifKb(
            51200,
            64 * 1024 * 1024,
            128 * 1024 * 1024,
        ));
    }

    public function test_maks_kb_dan_mb_mengikuti_konfigurasi_saat_test(): void
    {
        config([
            'image.upload_max_kb' => 10240,
            'audio.max_kb' => 51200,
        ]);

        $this->assertSame(10240, BatasUnggahan::maksKb());
        $this->assertSame(10, BatasUnggahan::maksMb());
        $this->assertSame(51200, BatasUnggahan::maksKb('audio'));
        $this->assertSame(50, BatasUnggahan::maksMb('audio'));
    }

    public function test_aturan_dan_pesan_dimensi_mengikuti_konfigurasi(): void
    {
        config(['image.absolute_max_dimension' => 6000]);

        $this->assertSame(6000, BatasUnggahan::maksDimensi());
        $this->assertSame(
            'dimensions:max_width=6000,max_height=6000',
            BatasUnggahan::aturanDimensi(),
        );
        $this->assertSame(
            'Dimensi gambar maksimal 6000×6000 piksel. Perkecil gambar lalu unggah ulang.',
            BatasUnggahan::pesanDimensi(),
        );

        config(['image.absolute_max_dimension' => 9000]);

        $this->assertSame(9000, BatasUnggahan::maksDimensi());
        $this->assertSame(
            'dimensions:max_width=9000,max_height=9000',
            BatasUnggahan::aturanDimensi(),
        );
    }
}
