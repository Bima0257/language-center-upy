<?php

namespace App\Modules\Ujian\Services;

use App\Models\Soal;

class LayananAsetUjian
{
    /**
     * Kumpulkan URL media unik (audio dan gambar) dari daftar soal.
     *
     * @param  iterable<int, Soal>  $daftarSoal
     * @return array<int, string>
     */
    public function dariSoal(iterable $daftarSoal, bool $asetPublik = false): array
    {
        $aset = [];

        foreach ($daftarSoal as $soal) {
            $materi = $soal->materiSoal;

            if ($materi === null) {
                continue;
            }

            $this->tambahkanPath($aset, $materi->url_audio, $asetPublik);
            $this->tambahkanPath($aset, $materi->url_gambar, $asetPublik);
        }

        return array_keys($aset);
    }

    /**
     * @param  array<string, true>  $aset
     */
    private function tambahkanPath(array &$aset, ?string $lokasi, bool $asetPublik): void
    {
        if (! is_string($lokasi) || trim($lokasi) === '') {
            return;
        }

        $aset[$this->urlMedia($lokasi, $asetPublik)] = true;
    }

    public function urlMedia(string $lokasi, bool $asetPublik = false): string
    {
        $lokasi = trim($lokasi);

        if ($asetPublik) {
            if (preg_match('#^https?://#i', $lokasi) === 1 || str_starts_with($lokasi, '/')) {
                return $lokasi;
            }

            return str_starts_with($lokasi, 'assets/')
                ? '/'.$lokasi
                : '/media/'.ltrim($lokasi, '/');
        }

        return '/media/'.ltrim($lokasi, '/');
    }
}
