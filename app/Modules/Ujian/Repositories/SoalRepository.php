<?php

namespace App\Modules\Ujian\Repositories;

use App\Models\BankSoal;
use App\Models\Section;
use App\Models\Soal;
use App\Modules\Ujian\Repositories\Contracts\SoalRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SoalRepository implements SoalRepositoryInterface
{
    public function paginateDenganFilter(array $filter = [], int $perPage = 20): LengthAwarePaginator
    {
        $sectionId = $filter['section_id'] ?? $filter['section'] ?? null;
        $bankSoalId = $filter['bank_soal_id'] ?? null;
        $materiId = $filter['materi_soal_id'] ?? null;
        $partSoalId = $filter['part_soal_id'] ?? null;

        return Soal::query()
            ->with(['materiSoal.mediaMateriSoal', 'bankSoal', 'section', 'partSoal'])
            ->withCount('partUjian')
            ->when($sectionId, fn ($q) => $q->where('soal.section_id', $sectionId))
            ->when($bankSoalId, fn ($q) => $q->where('soal.bank_soal_id', $bankSoalId))
            ->when($materiId, fn ($q) => $q->where('soal.materi_soal_id', $materiId))
            ->when($partSoalId, fn ($q) => $q->where('soal.part_soal_id', $partSoalId))
            ->orderBy('soal.created_at')
            ->orderBy('soal.urutan')
            ->orderBy('soal.id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginatorKosong(int $perPage = 20): LengthAwarePaginator
    {
        return Soal::query()->whereRaw('1 = 0')->paginate($perPage);
    }

    /**
     * @return array<string, int>
     */
    public function jumlahPerSectionDanPart(string $bankSoalId): array
    {
        $baris = DB::table('soal')
            ->where('bank_soal_id', $bankSoalId)
            ->selectRaw('section_id, part_soal_id, COUNT(*) as jumlah')
            ->groupBy('section_id', 'part_soal_id')
            ->get();

        $hasil = [];

        foreach ($baris as $item) {
            $data = (array) $item;
            $sectionId = (string) ($data['section_id'] ?? '');
            $partId = (string) ($data['part_soal_id'] ?? '');
            $hasil[$sectionId.'|'.$partId] = (int) ($data['jumlah'] ?? 0);
        }

        return $hasil;
    }

    public function find(string $id): ?Soal
    {
        return Soal::find($id);
    }

    public function digunakanDalamUjian(string $id): bool
    {
        return Soal::whereKey($id)->whereHas('partUjian')->exists();
    }

    public function create(array $data): Soal
    {
        return Soal::create($data);
    }

    public function buatBanyak(array $baris): void
    {
        foreach ($baris as $barisSoal) {
            Soal::create($barisSoal);
        }
    }

    public function grupMateriSoal(array $materiIds, ?string $kecualiSoalId = null): Collection
    {
        if ($materiIds === []) {
            return new Collection;
        }

        return Soal::query()
            ->select(['materi_soal_id', 'bank_soal_id', 'section_id', 'part_soal_id'])
            ->whereIn('materi_soal_id', $materiIds)
            ->when($kecualiSoalId, fn ($query) => $query->where('id', '!=', $kecualiSoalId))
            ->distinct()
            ->get();
    }

    public function soalUntukSection(string $sectionId): Collection
    {
        return Soal::with('materiSoal.mediaMateriSoal')
            ->where('section_id', $sectionId)
            ->get();
    }

    public function memilikiSoalDenganSection(string $sectionId): bool
    {
        return Soal::where('section_id', $sectionId)->exists();
    }

    public function update(Soal $soal, array $data): Soal
    {
        $soal->update($data);

        return $soal->fresh();
    }

    public function delete(Soal $soal): void
    {
        $soal->delete();
    }

    public function temukanBanyakUntukBank(string $bankId, array $ids): Collection
    {
        return Soal::query()
            ->where('bank_soal_id', $bankId)
            ->whereIn('id', $ids)
            ->get();
    }

    public function hitungDipakaiUjian(array $ids): int
    {
        return Soal::query()
            ->whereIn('id', $ids)
            ->whereHas('partUjian')
            ->count();
    }

    public function deleteBanyak(array $ids): int
    {
        return Soal::query()
            ->whereIn('id', $ids)
            ->delete();
    }

    public function urutanMaksimumMateriSoal(string $materiId): int
    {
        return Soal::where('materi_soal_id', $materiId)->max('urutan') ?? 0;
    }

    public function urutanMaksimumSoalDalamPart(
        string $bankId,
        string $sectionId,
        string $partSoalId,
    ): int {
        return (int) (Soal::query()
            ->where('bank_soal_id', $bankId)
            ->where('section_id', $sectionId)
            ->where('part_soal_id', $partSoalId)
            ->max('urutan') ?? 0);
    }

    public function urutanMaksimumSoal(
        string $bankId,
        string $sectionId,
        string $partSoalId,
        ?string $materiId = null,
    ): int {
        return (int) (Soal::query()
            ->where('bank_soal_id', $bankId)
            ->where('section_id', $sectionId)
            ->where('part_soal_id', $partSoalId)
            ->when(
                $materiId !== null,
                fn ($query) => $query->where('materi_soal_id', $materiId),
                fn ($query) => $query->whereNull('materi_soal_id'),
            )
            ->max('urutan') ?? 0);
    }

    public function semuaUntukPratinjauBank(string $bankId): Collection
    {
        return Soal::with(['materiSoal.mediaMateriSoal', 'section', 'partSoal'])
            ->where('bank_soal_id', $bankId)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }

    public function semuaKunciJawabanUntukBank(string $bankId): Collection
    {
        return Soal::with([
            'section:id,nama,urutan',
            'partSoal:id,nama,urutan',
            'materiSoal:id,urutan',
        ])
            ->select([
                'id',
                'bank_soal_id',
                'section_id',
                'part_soal_id',
                'materi_soal_id',
                'teks_soal',
                'kunci_jawaban',
                'urutan',
                'created_at',
            ])
            ->where('bank_soal_id', $bankId)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }

    public function soalDenganSectionUntukProgramTes(string $sectionId, ?string $programTesId, ?string $bankId = null): Collection
    {
        return Soal::query()
            ->select('soal.*')
            ->leftJoin('part_soal', 'part_soal.id', '=', 'soal.part_soal_id')
            ->leftJoin('materi_soal', 'materi_soal.id', '=', 'soal.materi_soal_id')
            ->where('soal.section_id', $sectionId)
            ->when($bankId, fn ($q) => $q->where('soal.bank_soal_id', $bankId))
            ->when($programTesId, fn ($q) => $q->whereHas('bankSoal', fn ($b) => $b->where('program_tes_id', $programTesId)))
            ->where(function ($query): void {
                $query->whereNull('soal.part_soal_id')
                    ->orWhere('part_soal.aktif', true);
            })
            ->orderByRaw('COALESCE(part_soal.urutan, 999999)')
            ->orderByRaw('COALESCE(materi_soal.urutan, 999999)')
            ->orderBy('materi_soal.id')
            ->orderBy('soal.urutan')
            ->orderBy('soal.id')
            ->get();
    }

    public function temukanDenganIdDenganMateriSoal(array $ids): Collection
    {
        return Soal::with(['materiSoal.mediaMateriSoal', 'section', 'partSoal'])
            ->whereIn('id', $ids)
            ->get();
    }

    public function soalDenganBankDanSectionTanpa(string $bankId, string $sectionId, array $kecualiIds): Collection
    {
        return Soal::with(['materiSoal.mediaMateriSoal', 'bankSoal'])
            ->where('bank_soal_id', $bankId)
            ->where('section_id', $sectionId)
            ->whereNotIn('id', $kecualiIds)
            ->orderBy('id')
            ->get();
    }

    public function cadanganDenganSection(array $sectionIds, ?string $programTesId, ?string $bankId, array $kecualiIds): Collection
    {
        return Soal::with(['materiSoal.mediaMateriSoal', 'section', 'partSoal'])
            ->whereIn('section_id', $sectionIds)
            ->when($bankId, fn ($q) => $q->where('bank_soal_id', $bankId))
            ->when($programTesId, fn ($q) => $q->whereHas('bankSoal', fn ($b) => $b->where('program_tes_id', $programTesId)))
            ->whereNotIn('id', $kecualiIds)
            ->get();
    }

    public function bankDenganSectionDanProgramTes(string $sectionId, ?string $programTesId, ?string $bankId = null): Collection
    {
        $bankIds = Soal::where('section_id', $sectionId)
            ->when($programTesId, fn ($q) => $q->whereHas('bankSoal', fn ($b) => $b->where('program_tes_id', $programTesId)))
            ->when($bankId, fn ($q) => $q->where('bank_soal_id', $bankId))
            ->distinct()
            ->pluck('bank_soal_id')
            ->all();

        return BankSoal::whereIn('id', $bankIds)->orderBy('nama')->get();
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function bankIdsPerSection(): array
    {
        return Soal::query()
            ->select(['section_id', 'bank_soal_id'])
            ->whereNotNull('section_id')
            ->distinct()
            ->get()
            ->groupBy('section_id')
            ->map(fn ($baris): array => $baris->pluck('bank_soal_id')->unique()->values()->all())
            ->all();
    }

    public function count(): int
    {
        return Soal::count();
    }

    public function hitungDenganSection(): \Illuminate\Support\Collection
    {
        $rows = DB::select('
            SELECT section_id, COUNT(*) as total
            FROM soal
            WHERE section_id IS NOT NULL
            GROUP BY section_id
            ORDER BY total DESC
        ');

        $sectionIds = array_column($rows, 'section_id');
        $sectionMap = Section::whereIn('id', $sectionIds)->get()->keyBy('id');

        $result = new \Illuminate\Support\Collection;
        foreach ($rows as $row) {
            $section = $sectionMap->get($row->section_id);

            $result->push([
                'label' => $section->nama ?? 'Unknown',
                'count' => (int) $row->total,
            ]);
        }

        return $result;
    }

    public function hitungDenganBank(): Collection
    {
        return Soal::selectRaw('bank_soal.nama as label, COUNT(*) as count')
            ->leftJoin('bank_soal', 'bank_soal.id', '=', 'soal.bank_soal_id')
            ->groupBy('bank_soal.nama')
            ->orderByDesc('count')
            ->get();
    }
}
