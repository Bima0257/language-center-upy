<?php

namespace App\Support;

class BatasUnggahan
{
    /**
     * Batas unggahan efektif dalam KB: nilai terkecil dari konfigurasi aplikasi
     * dan batas PHP (upload_max_filesize & post_max_size).
     */
    public static function maksKb(string $jenis = 'image'): int
    {
        $batasKonfigurasiKb = $jenis === 'audio'
            ? (int) config('audio.max_kb', 51200)
            : (int) config('image.upload_max_kb', 5120);

        // File fake pada test tidak melewati batas PHP, jadi pakai konfigurasi
        // agar hasil test tidak bergantung pada php.ini mesin penjalan.
        if (app()->runningUnitTests()) {
            return max(1, $batasKonfigurasiKb);
        }

        return self::batasEfektifKb(
            $batasKonfigurasiKb,
            self::bytesDariIni(ini_get('upload_max_filesize')),
            self::bytesDariIni(ini_get('post_max_size')),
        );
    }

    public static function maksMb(string $jenis = 'image'): int
    {
        return max(1, intdiv(self::maksKb($jenis), 1024));
    }

    public static function maksDimensi(): int
    {
        return max(1, (int) config('image.absolute_max_dimension', 6000));
    }

    public static function aturanDimensi(): string
    {
        $maks = self::maksDimensi();

        return 'dimensions:max_width='.$maks.',max_height='.$maks;
    }

    public static function pesanDimensi(): string
    {
        $maks = self::maksDimensi();

        return 'Dimensi gambar maksimal '.$maks.'×'.$maks.' piksel. Perkecil gambar lalu unggah ulang.';
    }

    public static function batasEfektifKb(
        int $batasKonfigurasiKb,
        int $batasUploadBytes,
        int $batasPostBytes,
    ): int {
        return max(1, min(
            $batasKonfigurasiKb,
            intdiv($batasUploadBytes, 1024),
            intdiv($batasPostBytes, 1024),
        ));
    }

    public static function bytesDariIni(string|false|null $nilai): int
    {
        if ($nilai === false || $nilai === null) {
            return PHP_INT_MAX;
        }

        $nilai = trim($nilai);

        if ($nilai === '' || $nilai === '0' || $nilai === '-1') {
            return PHP_INT_MAX;
        }

        $angka = (int) $nilai;

        return match (strtolower($nilai[strlen($nilai) - 1])) {
            'g' => $angka * 1024 * 1024 * 1024,
            'm' => $angka * 1024 * 1024,
            'k' => $angka * 1024,
            default => $angka,
        };
    }
}
