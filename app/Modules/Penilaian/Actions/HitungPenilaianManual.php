<?php

namespace App\Modules\Penilaian\Actions;

use App\Exceptions\PesanPenggunaException;
use App\Modules\Penilaian\DTOs\HasilPenilaianSesi;
use App\Modules\Penilaian\DTOs\HasilSkorSection;
use App\Modules\Penilaian\Services\LayananInterpretasiSkor;
use Illuminate\Validation\ValidationException;

class HitungPenilaianManual
{
    public function __construct(
        private HitungSkorTotal $hitungSkorTotal,
        private LayananInterpretasiSkor $layananInterpretasi,
    ) {}

    /**
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, int|float|string|null>  $nilaiSection
     */
    public function execute(array $snapshot, array $nilaiSection): HasilPenilaianSesi
    {
        $aturanList = $snapshot['aturan'] ?? [];

        if (! is_array($aturanList) || $aturanList === []) {
            throw ValidationException::withMessages([
                'nilai' => 'Aturan penilaian program tes belum dikonfigurasi.',
            ]);
        }

        $idSectionDikenal = collect($aturanList)
            ->pluck('section_id')
            ->filter()
            ->map(fn (mixed $id): string => (string) $id)
            ->values()
            ->all();

        $idSectionTidakDikenal = array_diff(array_keys($nilaiSection), $idSectionDikenal);

        if ($idSectionTidakDikenal !== []) {
            throw ValidationException::withMessages([
                'nilai' => 'Terdapat section yang tidak dikenal pada aturan penilaian.',
            ]);
        }

        $hasilSection = [];

        foreach ($aturanList as $aturan) {
            $sectionId = (string) ($aturan['section_id'] ?? '');
            $namaSection = (string) ($aturan['nama_section'] ?? $aturan['kode_section'] ?? 'Section');

            if ($sectionId === '') {
                throw ValidationException::withMessages([
                    'nilai' => 'Aturan penilaian memiliki section tanpa ID.',
                ]);
            }

            $nilai = $nilaiSection[$sectionId] ?? null;

            if ($nilai === null || $nilai === '' || ! is_numeric($nilai)) {
                throw ValidationException::withMessages([
                    'nilai.'.$sectionId => "Nilai section {$namaSection} wajib diisi.",
                ]);
            }

            $skor = (float) $nilai;
            $minimum = (float) ($aturan['skor_skala_minimum'] ?? 0);
            $maksimum = (float) ($aturan['skor_skala_maksimum'] ?? 0);

            if ($skor < $minimum || $skor > $maksimum) {
                throw ValidationException::withMessages([
                    'nilai.'.$sectionId => "Nilai {$namaSection} harus antara {$minimum} dan {$maksimum}.",
                ]);
            }

            $hasilSection[] = new HasilSkorSection(
                sectionId: $sectionId,
                kodeSection: (string) ($aturan['kode_section'] ?? ''),
                namaSection: $namaSection,
                jumlahBenar: 0,
                jumlahSoal: 0,
                skorSkala: $skor,
                rincian: [],
                systemKey: isset($aturan['system_key']) ? (string) $aturan['system_key'] : null,
            );
        }

        $total = $this->hitungSkorTotal->execute(array_map(
            fn (HasilSkorSection $hasil): float => $hasil->skorSkala,
            $hasilSection,
        ));
        $totalMaksimum = (float) ($snapshot['skala_total_maksimum']
            ?? collect($aturanList)->sum('skor_skala_maksimum'));

        try {
            $interpretasi = $this->layananInterpretasi->cari(
                is_array($snapshot['interpretasi'] ?? null) ? $snapshot['interpretasi'] : [],
                $total,
            );
        } catch (PesanPenggunaException $exception) {
            throw ValidationException::withMessages([
                'nilai' => $exception->getMessage(),
            ]);
        }

        return new HasilPenilaianSesi(
            skemaPenilaianId: (string) ($snapshot['skema_penilaian_id'] ?? ''),
            skorSection: $hasilSection,
            total: $total,
            totalMaksimum: round($totalMaksimum, 1),
            lulus: (bool) ($interpretasi['lulus'] ?? false),
            tingkatCefr: isset($interpretasi['tingkat_cefr']) ? (string) $interpretasi['tingkat_cefr'] : null,
            labelTingkat: isset($interpretasi['label_tingkat']) ? (string) $interpretasi['label_tingkat'] : null,
            deskripsiTingkat: isset($interpretasi['deskripsi']) ? (string) $interpretasi['deskripsi'] : null,
        );
    }
}
