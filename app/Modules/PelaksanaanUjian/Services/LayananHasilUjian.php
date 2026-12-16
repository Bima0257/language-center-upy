<?php

namespace App\Modules\PelaksanaanUjian\Services;

use App\Enums\ModeUjian;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\Ujian;
use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;

class LayananHasilUjian
{
    public function __construct(
        private SertifikatRepositoryInterface $sertifikatRepo,
        private LayananPelaksanaanUjian $layananPelaksanaan,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function data(SesiUjian $sesi, bool $sertakanReview = true): array
    {
        $sesi->loadMissing([
            'jawaban',
            'ujian.programTes',
            'ujian.partUjian.section',
            'slotUjian.periodeUjian.ujian.programTes',
            'slotUjian.periodeUjian.ujian.partUjian.section',
            'hasilPenilaian.section',
        ]);

        $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;
        $sertifikat = $this->sertifikatRepo->temukanUntukSesi($sesi->id);

        $data = [
            'sesi' => [
                'id' => $sesi->id,
                'status' => $sesi->status->value,
                'diserahkan_pada' => $sesi->diserahkan_pada?->toIso8601String(),
                'tanggal_ujian' => $sesi->slotUjian?->tanggal?->toDateString(),
                'ditandai' => (bool) $sesi->ditandai,
                'status_tinjauan' => $sesi->status_tinjauan,
                'sertifikat_gagal_pada' => $sesi->sertifikat_gagal_pada?->toIso8601String(),
            ],
            'ujian' => [
                'judul' => $ujian?->judul,
                'program_tes' => $ujian?->programTes?->nama,
                'mode' => $ujian?->mode?->value,
                'tampilkan_kunci' => $ujian?->mode === ModeUjian::TRYOUT,
            ],
            'skor' => [
                'membaca' => (float) ($sesi->skor_membaca ?? 0),
                'menyimak' => (float) ($sesi->skor_menyimak ?? 0),
                'total' => $sesi->skor_total !== null ? (float) $sesi->skor_total : null,
                'total_maksimum' => $sesi->skor_total_maksimum !== null ? (float) $sesi->skor_total_maksimum : null,
                'lulus' => $sesi->lulus,
                'tingkat_cefr' => $sesi->tingkat_cefr,
                'label_tingkat' => $sesi->label_tingkat,
                'deskripsi_tingkat' => $sesi->deskripsi_tingkat,
            ],
            'sections' => $sesi->hasilPenilaian
                ->sortBy(fn ($hasil) => $hasil->section->urutan)
                ->map(fn ($hasil): array => [
                    'nama' => $hasil->section->nama,
                    'jumlah_benar' => (int) $hasil->jumlah_benar,
                    'jumlah_soal' => (int) $hasil->jumlah_soal,
                    'skor' => (float) $hasil->skor_skala,
                    'manual' => (bool) data_get($hasil->rincian, 'manual', false),
                ])
                ->values()
                ->all(),
            'sertifikat' => $sertifikat !== null ? [
                'id' => $sertifikat->id,
                'nomor_sertifikat' => $sertifikat->nomor_sertifikat,
                'diterbitkan_pada' => $sertifikat->diterbitkan_pada->toIso8601String(),
                'berlaku_hingga' => $sertifikat->berlaku_hingga->toDateString(),
            ] : null,
        ];

        if ($sertakanReview) {
            $data['review'] = $this->susunReview($sesi, $ujian);
        }

        return $data;
    }

    /**
     * Data rekap hasil untuk peserta: tanpa review soal, jawaban, maupun kunci.
     *
     * @return array<string, mixed>
     */
    public function dataRekap(SesiUjian $sesi): array
    {
        return $this->data($sesi, false);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function susunReview(SesiUjian $sesi, ?Ujian $ujian): array
    {
        if ($ujian === null) {
            return [];
        }

        $daftarSoal = $this->layananPelaksanaan
            ->soalUntukPenilaian($sesi)
            ->sortBy(function (Soal $soal): string {
                $urutanPart = $soal->partSoal === null ? 999 : $soal->partSoal->urutan;

                return sprintf(
                    '%03d-%03d-%03d',
                    $soal->section->urutan,
                    $urutanPart,
                    $soal->urutan,
                );
            })
            ->values();

        $nomor = 0;
        $tampilkanKunci = $ujian->mode === ModeUjian::TRYOUT;

        return $daftarSoal
            ->map(function (Soal $soal) use ($sesi, &$nomor, $tampilkanKunci): array {
                $nomor++;
                $jawaban = $sesi->jawaban->firstWhere('soal_id', $soal->id);
                $teksJawaban = $jawaban?->teks_jawaban;
                $dijawab = $teksJawaban !== null && trim((string) $teksJawaban) !== '';
                $benar = $dijawab
                    ? ($jawaban->benar ?? $teksJawaban === $soal->kunci_jawaban)
                    : false;

                $baris = [
                    'nomor' => $nomor,
                    'soal_id' => $soal->id,
                    'section_id' => $soal->section_id,
                    'section_nama' => $soal->section->nama,
                    'section_kode' => $soal->section->kode,
                    'part_nama' => $soal->partSoal === null ? 'Soal Standalone' : $soal->partSoal->nama,
                    'teks_soal' => $soal->teks_soal,
                    'pilihan_a' => $soal->pilihan_a,
                    'pilihan_b' => $soal->pilihan_b,
                    'pilihan_c' => $soal->pilihan_c,
                    'pilihan_d' => $soal->pilihan_d,
                    'jawaban_peserta' => $dijawab ? $teksJawaban : null,
                    'benar' => (bool) $benar,
                    'materi_judul' => $soal->materiSoal?->judul,
                ];

                // Kunci jawaban hanya dibuka untuk review tryout; ujian resmi tetap tersembunyi.
                if ($tampilkanKunci) {
                    $baris['kunci_jawaban'] = $soal->kunci_jawaban;
                }

                return $baris;
            })
            ->all();
    }
}
