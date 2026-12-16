<?php

namespace App\Modules\PelaksanaanUjian\Services;

use App\Models\Jawaban;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\Ujian;
use App\Modules\Ujian\Repositories\Contracts\PartUjianRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\SoalRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use App\Modules\Ujian\Services\LayananKebijakanMateriSoal;
use Illuminate\Database\Eloquent\Collection;

class LayananPelaksanaanUjian
{
    public function __construct(
        private PartUjianRepositoryInterface $partRepo,
        private SoalRepositoryInterface $soalRepo,
        private UjianRepositoryInterface $ujianRepo,
        private LayananKebijakanMateriSoal $kebijakanMateri,
    ) {}

    /**
     * Soal yang boleh dilihat peserta saat ini: hanya section yang sedang aktif.
     *
     * @return Collection<int, Soal>
     */
    public function soalUntukSesi(SesiUjian $sesi): Collection
    {
        $partAktif = $sesi->partUjianAktif;

        if ($partAktif === null) {
            return new Collection;
        }

        $idSoal = $this->idSoalUntukSectionAktif($sesi);

        if ($idSoal === []) {
            return new Collection;
        }

        $urutanSoal = array_flip($idSoal);
        $materi = $this->kebijakanMateri->materiUntuk($partAktif->section_id);

        return $this->soalRepo
            ->temukanDenganIdDenganMateriSoal($idSoal)
            ->sortBy(fn (Soal $dataSoal): int => $urutanSoal[$dataSoal->id] ?? PHP_INT_MAX)
            ->values()
            ->each(function (Soal $dataSoal) use ($materi): void {
                if ($materi !== null) {
                    $dataSoal->materi = $materi;
                }

                $dataSoal->makeHidden('kunci_jawaban');
            });
    }

    /**
     * @return array{total: int, terjawab: int}
     */
    public function ringkasanSoalUntukSesi(SesiUjian $sesi): array
    {
        $sesi->loadMissing('jawaban');

        $idSoal = $this->soalUntukPenilaian($sesi)->pluck('id');
        $petaSoal = $idSoal->flip();
        $terjawab = $sesi->jawaban
            ->filter(fn (Jawaban $jawaban): bool => $petaSoal->has($jawaban->soal_id)
                && trim((string) $jawaban->teks_jawaban) !== '')
            ->count();

        return [
            'total' => $idSoal->count(),
            'terjawab' => $terjawab,
        ];
    }

    public function soalDalamSectionAktif(SesiUjian $sesi, string $soalId): ?Soal
    {
        if (! in_array($soalId, $this->idSoalUntukSectionAktif($sesi), true)) {
            return null;
        }

        return $this->soalRepo->temukanDenganIdDenganMateriSoal([$soalId])->first();
    }

    /**
     * @return array<int, string>
     */
    public function idSoalUntukSectionAktif(SesiUjian $sesi): array
    {
        $partAktif = $sesi->partUjianAktif;

        if ($partAktif === null) {
            return [];
        }

        $idSoal = $this->partRepo->idSoalDalamPart($partAktif->id);

        if ($idSoal !== []) {
            return $idSoal;
        }

        $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;

        if ($ujian === null) {
            return [];
        }

        return $this->soalRepo
            ->soalDenganSectionUntukProgramTes(
                $partAktif->section_id,
                $ujian->program_tes_id,
                $partAktif->bank_soal_id,
            )
            ->pluck('id')
            ->all();
    }

    /**
     * @return Collection<int, Soal>
     */
    public function soalUntukPenilaian(SesiUjian $sesi): Collection
    {
        $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;

        if ($ujian === null) {
            return new Collection;
        }

        return $this->kumpulkanSoalUntukUjian($ujian, false);
    }

    /**
     * @return Collection<int, Ujian>
     */
    public function daftarTryoutTersedia(?string $programStudiId = null): Collection
    {
        return $this->ujianRepo->semuaTryoutTersedia($programStudiId);
    }

    /**
     * @return Collection<int, Soal>
     */
    public function soalUntukUjian(Ujian $ujian): Collection
    {
        return $this->kumpulkanSoalUntukUjian($ujian, false);
    }

    /**
     * Soal yang benar-benar terpasang sebagai pivot pada part ujian, tanpa cadangan bank.
     *
     * @return Collection<int, Soal>
     */
    public function soalTerpasangUntukUjian(Ujian $ujian): Collection
    {
        $barisPivot = $this->partRepo->barisPivotDenganIdPart($ujian->partUjian->pluck('id'));
        $idSoalPivot = $barisPivot->pluck('soal_id');

        if ($idSoalPivot->isEmpty()) {
            return new Collection;
        }

        return $this->soalRepo->temukanDenganIdDenganMateriSoal($idSoalPivot->all())
            ->each(function (Soal $dataSoal) use ($barisPivot): void {
                $baris = $barisPivot->firstWhere('soal_id', $dataSoal->id);
                $dataSoal->urutan = $baris !== null ? $baris->urutan : $dataSoal->urutan;
            })
            ->sortBy('urutan')
            ->values();
    }

    /**
     * @return Collection<int, Soal>
     */
    private function kumpulkanSoalUntukUjian(Ujian $ujian, bool $sertakanMateri): Collection
    {
        $partUjian = $ujian->partUjian;

        $barisPivot = $this->partRepo->barisPivotDenganIdPart($partUjian->pluck('id'));
        $idSoalPivot = $barisPivot->pluck('soal_id');

        $soal = new Collection;

        if ($barisPivot->isNotEmpty()) {
            $soal = $this->soalRepo->temukanDenganIdDenganMateriSoal($idSoalPivot->all())
                ->each(function (Soal $dataSoal) use ($barisPivot): void {
                    $baris = $barisPivot->firstWhere('soal_id', $dataSoal->id);
                    $dataSoal->urutan = $baris !== null ? $baris->urutan : $dataSoal->urutan;
                })
                ->sortBy('urutan')
                ->values();
        }

        $partKosong = $partUjian->filter(fn ($part) => ! $barisPivot->where('part_ujian_id', $part->id)->count());

        if ($partKosong->isNotEmpty()) {
            $sectionIds = $partKosong->pluck('section_id')->filter()->unique()->values()->all();
            $bankIds = $partKosong->pluck('bank_soal_id')->filter()->unique()->all();

            $cadangan = $this->soalRepo->cadanganDenganSection(
                $sectionIds,
                $ujian->program_tes_id,
                count($bankIds) === 1 ? $bankIds[0] : null,
                $idSoalPivot->all(),
            );

            $soal = $soal->merge($cadangan);
        }

        if (! $sertakanMateri) {
            return $soal;
        }

        return $soal->each(function (Soal $dataSoal): void {
            $materi = $this->kebijakanMateri->materiUntuk($dataSoal->section_id);

            if ($materi !== null) {
                $dataSoal->materi = $materi;
            }
        });
    }
}
