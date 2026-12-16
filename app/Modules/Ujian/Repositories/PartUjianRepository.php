<?php

namespace App\Modules\Ujian\Repositories;

use App\Models\PartSoal;
use App\Models\PartSoalUjian;
use App\Models\PartUjian;
use App\Models\SoalPartUjian;
use App\Models\Ujian;
use App\Modules\Ujian\Repositories\Contracts\PartUjianRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

class PartUjianRepository implements PartUjianRepositoryInterface
{
    public function create(array $data): PartUjian
    {
        return PartUjian::create($data);
    }

    /**
     * @return Collection<int, PartUjian>
     */
    public function semuaUntukUjian(Ujian $ujian): Collection
    {
        return PartUjian::with('section')
            ->where('ujian_id', $ujian->id)
            ->orderBy('urutan')
            ->get();
    }

    public function partPertama(string $ujianId): ?PartUjian
    {
        return PartUjian::with('section')
            ->where('ujian_id', $ujianId)
            ->orderBy('urutan')
            ->first();
    }

    public function partBerikutnya(string $ujianId, int $urutan): ?PartUjian
    {
        return PartUjian::with('section')
            ->where('ujian_id', $ujianId)
            ->where('urutan', '>', $urutan)
            ->orderBy('urutan')
            ->first();
    }

    public function update(PartUjian $part, array $data): PartUjian
    {
        $part->update($data);

        return $part->fresh();
    }

    public function delete(PartUjian $part): void
    {
        $part->delete();
    }

    public function soalDikelompokkanDenganPart(BaseCollection $partIds): BaseCollection
    {
        return SoalPartUjian::with(['soal.materiSoal.mediaMateriSoal', 'soal.partSoal'])
            ->whereIn('part_ujian_id', $partIds)
            ->orderBy('part_ujian_id')
            ->orderBy('urutan')
            ->get()
            ->groupBy('part_ujian_id');
    }

    public function partSoalDikelompokkanDenganPart(BaseCollection $partIds): BaseCollection
    {
        return PartSoalUjian::whereIn('part_ujian_id', $partIds)
            ->get()
            ->groupBy('part_ujian_id');
    }

    /**
     * @param  array<string>  $partSoalIds
     * @return array<string>
     */
    public function idPartSoalDalamUjianAktif(array $partSoalIds): array
    {
        if ($partSoalIds === []) {
            return [];
        }

        return PartSoalUjian::whereIn('part_soal_id', $partSoalIds)
            ->whereHas('partUjian.ujian', fn ($query) => $query->where('aktif', true))
            ->distinct()
            ->pluck('part_soal_id')
            ->all();
    }

    /**
     * @param  array<string>  $sectionIds
     * @return array<string>
     */
    public function idSectionDalamUjianAktif(array $sectionIds): array
    {
        if ($sectionIds === []) {
            return [];
        }

        return PartUjian::whereIn('section_id', $sectionIds)
            ->whereHas('ujian', fn ($query) => $query->where('aktif', true))
            ->distinct()
            ->pluck('section_id')
            ->all();
    }

    /**
     * @param  array<string>  $partSoalIds
     */
    public function hapusPartSoalDalamUjianNonaktif(array $partSoalIds): void
    {
        if ($partSoalIds === []) {
            return;
        }

        PartSoalUjian::whereIn('part_soal_id', $partSoalIds)
            ->whereHas('partUjian.ujian', fn ($query) => $query->where('aktif', false))
            ->delete();
    }

    /**
     * @param  Collection<int, PartSoal>  $partSoal
     */
    public function lampirkanPartSoalKeUjianNonaktif(Collection $partSoal): void
    {
        $partSoalAktif = $partSoal
            ->filter(fn (PartSoal $part): bool => $part->aktif === true)
            ->values();

        if ($partSoalAktif->isEmpty()) {
            return;
        }

        foreach ($partSoalAktif as $part) {
            $daftarPartUjian = PartUjian::whereHas('ujian', fn ($query) => $query->where('aktif', false))
                ->where('bank_soal_id', $part->bank_soal_id)
                ->where('section_id', $part->section_id)
                ->get(['id']);

            foreach ($daftarPartUjian as $partUjian) {
                $sudahTerpasang = PartSoalUjian::where('part_ujian_id', $partUjian->id)
                    ->where('part_soal_id', $part->id)
                    ->exists();

                if ($sudahTerpasang) {
                    continue;
                }

                $urutan = (int) (PartSoalUjian::where('part_ujian_id', $partUjian->id)->max('urutan') ?? 0) + 1;

                PartSoalUjian::create([
                    'part_ujian_id' => $partUjian->id,
                    'part_soal_id' => $part->id,
                    'urutan' => $urutan,
                ]);
            }
        }
    }

    /**
     * @return Collection<int, SoalPartUjian>
     */
    public function barisPivotDenganIdPart(BaseCollection $partIds): Collection
    {
        return SoalPartUjian::whereIn('part_ujian_id', $partIds)->get();
    }

    public function buatAtauTemukanPivotSoal(string $partId, string $soalId, int $urutan): void
    {
        SoalPartUjian::firstOrCreate(
            ['part_ujian_id' => $partId, 'soal_id' => $soalId],
            ['urutan' => $urutan],
        );
    }

    public function buatPivotSoal(string $partId, string $soalId, int $urutan): void
    {
        SoalPartUjian::create([
            'part_ujian_id' => $partId,
            'soal_id' => $soalId,
            'urutan' => $urutan,
        ]);
    }

    /**
     * @return array<string>
     */
    public function idSoalDalamPart(string $partId): array
    {
        return SoalPartUjian::where('part_ujian_id', $partId)
            ->orderBy('urutan')
            ->orderBy('id')
            ->pluck('soal_id')
            ->all();
    }

    public function urutanSoalBerikutnya(string $partId): int
    {
        return (SoalPartUjian::where('part_ujian_id', $partId)->max('urutan') ?? 0) + 1;
    }

    public function perbaruiUrutanSoal(string $partId, string $soalId, int $urutan): void
    {
        SoalPartUjian::where('part_ujian_id', $partId)
            ->where('soal_id', $soalId)
            ->update(['urutan' => $urutan]);
    }

    public function perbaruiAtauBuatPivotPartSoal(string $partId, string $partSoalId, int $urutan): void
    {
        PartSoalUjian::updateOrCreate(
            ['part_ujian_id' => $partId, 'part_soal_id' => $partSoalId],
            ['urutan' => $urutan],
        );
    }

    /**
     * @return array<string>
     */
    public function idPartSoalDalamPartBerurutan(string $partId): array
    {
        return PartSoalUjian::where('part_ujian_id', $partId)
            ->orderBy('urutan')
            ->pluck('part_soal_id')
            ->all();
    }

    /**
     * @return Collection<int, SoalPartUjian>
     */
    public function barisSoalDenganSoal(string $partId): Collection
    {
        return SoalPartUjian::with('soal')
            ->where('part_ujian_id', $partId)
            ->orderBy('urutan')
            ->get();
    }

    public function perbaruiUrutanPivotSoal(string $barisId, int $urutan): void
    {
        SoalPartUjian::whereKey($barisId)->update(['urutan' => $urutan]);
    }

    public function jumlahSoalDalamPart(string $partId): int
    {
        return SoalPartUjian::where('part_ujian_id', $partId)->count();
    }

    public function perbaruiJumlahSoal(PartUjian $part, int $jumlah): void
    {
        $part->update(['jumlah_soal' => $jumlah]);
    }
}
