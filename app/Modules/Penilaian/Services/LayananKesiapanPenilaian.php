<?php

namespace App\Modules\Penilaian\Services;

use App\Exceptions\PesanPenggunaException;
use App\Models\Ujian;
use App\Modules\Penilaian\Repositories\Contracts\AturanPenilaianRepositoryInterface;
use App\Modules\Penilaian\Repositories\Contracts\SkemaPenilaianRepositoryInterface;
use Illuminate\Validation\ValidationException;

class LayananKesiapanPenilaian
{
    public function __construct(
        private SkemaPenilaianRepositoryInterface $skemaRepo,
        private AturanPenilaianRepositoryInterface $aturanRepo,
        private LayananValidasiInterpretasiSkor $validasiInterpretasi,
    ) {}

    public function pastikanSiap(Ujian $ujian): void
    {
        $ujian->loadMissing('programTes');

        if (! $ujian->programTes->aktif) {
            throw ValidationException::withMessages([
                'ujian' => 'Program tes tidak aktif.',
            ]);
        }

        $skema = $this->skemaRepo->untukProgram($ujian->program_tes_id);
        $aturanPerSection = $this->aturanRepo->semuaUntukSkema($skema->id)->keyBy('section_id');
        $partUjian = $ujian->partUjian()
            ->with('section')
            ->withCount('soalPartUjian')
            ->get();

        if ($partUjian->isEmpty()) {
            throw ValidationException::withMessages([
                'ujian' => 'Ujian belum memiliki part dan soal.',
            ]);
        }

        foreach ($partUjian as $part) {
            $aturan = $aturanPerSection->get($part->section_id);

            if ($aturan === null) {
                throw ValidationException::withMessages([
                    'ujian' => "Section {$part->section->nama} belum memiliki aturan penilaian.",
                ]);
            }

            if (! $part->section->aktif) {
                throw ValidationException::withMessages([
                    'ujian' => "Section {$part->section->nama} tidak aktif.",
                ]);
            }

            $jumlahSoal = (int) $part->soal_part_ujian_count;

            if ($jumlahSoal === 0) {
                throw ValidationException::withMessages([
                    'ujian' => "Section {$part->section->nama} belum memiliki soal.",
                ]);
            }

            if ($jumlahSoal > $aturan->skor_mentah_maksimum) {
                throw ValidationException::withMessages([
                    'ujian' => "Jumlah soal {$part->section->nama} ({$jumlahSoal}) melebihi skor mentah maksimum ({$aturan->skor_mentah_maksimum}).",
                ]);
            }
        }

        foreach ($aturanPerSection as $aturan) {
            if ($aturan->section_id === null || ! $partUjian->contains('section_id', $aturan->section_id)) {
                $namaSection = $aturan->kode_section;

                throw ValidationException::withMessages([
                    'ujian' => "Ujian belum memiliki soal untuk section {$namaSection}.",
                ]);
            }
        }

        $rentangInterpretasi = $skema->interpretasiSkor
            ->map(fn ($rentang): array => [
                'skor_minimum' => $rentang->skor_minimum,
                'skor_maksimum' => $rentang->skor_maksimum,
            ])
            ->values()
            ->all();

        $this->validasiInterpretasi->pastikanValid(
            $rentangInterpretasi,
            $skema->skala_total_minimum !== null ? (float) $skema->skala_total_minimum : null,
            $skema->skala_total_maksimum !== null ? (float) $skema->skala_total_maksimum : null,
            true,
            'ujian',
        );
    }

    public function pastikanSiapUntukMulai(Ujian $ujian): void
    {
        try {
            $this->pastikanSiap($ujian);
        } catch (ValidationException $exception) {
            throw new PesanPenggunaException($exception->validator->errors()->first());
        }
    }
}
