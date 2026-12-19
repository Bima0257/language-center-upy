<?php

namespace App\Modules\PelaksanaanUjian\Services;

use App\Exceptions\PesanPenggunaException;
use App\Models\Jawaban;
use App\Models\PartUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\Ujian;
use App\Modules\Ujian\Repositories\Contracts\PartUjianRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\SoalRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use App\Modules\Ujian\Services\LayananAsetUjian;
use App\Modules\Ujian\Services\LayananKebijakanMateriSoal;
use Illuminate\Database\Eloquent\Collection;

class LayananPelaksanaanUjian
{
    public function __construct(
        private PartUjianRepositoryInterface $partRepo,
        private SoalRepositoryInterface $soalRepo,
        private UjianRepositoryInterface $ujianRepo,
        private LayananKebijakanMateriSoal $kebijakanMateri,
        private LayananAsetUjian $layananAset,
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

        $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;
        $nomorAwal = $this->nomorAwalUntukPart($partAktif, $ujian);
        $urutanSoal = array_flip($idSoal);
        $materi = $this->kebijakanMateri->materiUntuk($partAktif->section_id);

        return $this->soalRepo
            ->temukanDenganIdDenganMateriSoal($idSoal)
            ->sortBy(fn (Soal $dataSoal): int => $urutanSoal[$dataSoal->id] ?? PHP_INT_MAX)
            ->values()
            ->each(function (Soal $dataSoal) use ($materi, $urutanSoal, $nomorAwal): void {
                $posisi = $urutanSoal[$dataSoal->id] ?? null;

                if ($posisi !== null) {
                    $dataSoal->urutan = $posisi + 1;
                    $dataSoal->setAttribute('nomor_global', $nomorAwal + $posisi);
                }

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

    public function materiAudioDalamSectionAktif(SesiUjian $sesi, string $materiSoalId): bool
    {
        return $this->soalUntukSesi($sesi)
            ->contains(fn (Soal $soal): bool => $soal->materi_soal_id === $materiSoalId
                && $soal->materi === 'audio'
                && $soal->materiSoal?->memiliki_audio === true);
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

        $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;

        if ($ujian === null) {
            return [];
        }

        return $this->idSoalUntukPart($partAktif, $ujian);
    }

    /**
     * @return array<int, string>
     */
    private function idSoalUntukPart(PartUjian $part, Ujian $ujian): array
    {
        $idSoal = $this->partRepo->idSoalDalamPart($part->id);

        if ($idSoal !== []) {
            return $idSoal;
        }

        return $this->soalRepo
            ->soalDenganSectionUntukProgramTes(
                $part->section_id,
                $ujian->program_tes_id,
                $part->bank_soal_id,
            )
            ->pluck('id')
            ->all();
    }

    private function nomorAwalUntukPart(PartUjian $partAktif, ?Ujian $ujian): int
    {
        if ($ujian === null) {
            return 1;
        }

        $nomorAwal = 1;

        foreach ($this->partRepo->semuaUntukUjian($ujian) as $part) {
            if ($part->id === $partAktif->id) {
                break;
            }

            $nomorAwal += count($this->idSoalUntukPart($part, $ujian));
        }

        return $nomorAwal;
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
     * @return Collection<int, Ujian>
     */
    public function daftarTryoutTersediaDenganAset(?string $programStudiId = null): Collection
    {
        return $this->daftarTryoutTersedia($programStudiId)
            ->each(function (Ujian $ujian): void {
                $ujian->setAttribute('aset', $this->daftarAsetUjian($ujian));
            });
    }

    /**
     * @return Collection<int, Soal>
     */
    public function soalUntukUjian(Ujian $ujian): Collection
    {
        return $this->kumpulkanSoalUntukUjian($ujian, false);
    }

    /**
     * @return array<int, string>
     */
    public function daftarAsetUjian(Ujian $ujian): array
    {
        return $this->layananAset->dariSoal($this->soalUntukUjian($ujian));
    }

    /**
     * @return array<int, string>
     */
    public function daftarAsetTryout(Pengguna $pengguna, string $ujianId): array
    {
        $ujian = $this->ujianRepo->temukanTryout($ujianId);

        if ($ujian === null || ! $ujian->aktif || ! $ujian->programTes->aktif) {
            throw new PesanPenggunaException('Ujian tryout tidak tersedia atau sudah tidak aktif.');
        }

        if (! $pengguna->adalahPesertaUjian()) {
            throw new PesanPenggunaException('Hanya peserta ujian yang dapat mengikuti tryout.');
        }

        if (! $ujian->terbukaUntuk($pengguna)) {
            throw new PesanPenggunaException('Ujian ini tidak tersedia untuk program studi Anda.');
        }

        return $this->daftarAsetUjian($ujian);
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
