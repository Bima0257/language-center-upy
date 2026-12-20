<?php

namespace App\Modules\Ujian\Repositories;

use App\Enums\StatusSesi;
use App\Models\BankSoal;
use App\Modules\Ujian\Repositories\Contracts\BankSoalRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BankSoalRepository implements BankSoalRepositoryInterface
{
    public function semuaDenganProgramTesDanJumlah(?string $programTesId = null): Collection
    {
        return BankSoal::with(['programTes' => fn ($query) => $query->withCount([
            'section as section_aktif_count' => fn ($sectionQuery) => $sectionQuery->where('aktif', true),
        ])])
            ->withCount([
                'soal',
                'partUjian',
                'partSoal',
                'materiSoal',
                'partUjian as part_ujian_aktif_count' => fn ($query) => $query->whereHas(
                    'ujian',
                    fn ($ujianQuery) => $ujianQuery->where('aktif', true),
                ),
                'partUjian as part_ujian_berskor_count' => fn ($query) => $query->whereHas(
                    'ujian.sesiUjian',
                    fn ($sesiQuery) => $sesiQuery
                        ->where('status', StatusSesi::SUBMITTED)
                        ->whereNotNull('skor_total'),
                ),
            ])
            ->when($programTesId !== null, fn ($query) => $query->where('program_tes_id', $programTesId))
            ->orderBy('nama')
            ->get();
    }

    public function semuaAktifBerurutan(): Collection
    {
        return BankSoal::withCount('partUjian')
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();
    }

    public function semuaAktifDenganProgramTesDanJumlah(?string $programTesId = null): Collection
    {
        return BankSoal::with('programTes')
            ->withCount(['soal', 'partUjian'])
            ->where('aktif', true)
            ->when($programTesId !== null, fn ($query) => $query->where('program_tes_id', $programTesId))
            ->orderBy('nama')
            ->get();
    }

    public function semuaAktifDenganProgramTesBerurutan(?string $programTesId = null): Collection
    {
        return BankSoal::with('programTes')
            ->where('aktif', true)
            ->when($programTesId !== null, fn ($query) => $query->where('program_tes_id', $programTesId))
            ->orderBy('nama')
            ->get();
    }

    public function find(string $id): ?BankSoal
    {
        return BankSoal::withCount('partUjian')->find($id);
    }

    public function digunakanDalamUjian(string $id): bool
    {
        return BankSoal::whereKey($id)->whereHas('partUjian')->exists();
    }

    public function digunakanDalamUjianAktif(string $id): bool
    {
        return BankSoal::whereKey($id)
            ->whereHas('partUjian.ujian', fn ($query) => $query->where('aktif', true))
            ->exists();
    }

    public function digunakanDalamUjianBerskor(string $id): bool
    {
        return BankSoal::whereKey($id)
            ->whereHas('partUjian.ujian.sesiUjian', fn (Builder $query) => $query
                ->where('status', StatusSesi::SUBMITTED)
                ->whereNotNull('skor_total'))
            ->exists();
    }

    public function adaAktif(string $id): bool
    {
        return BankSoal::whereKey($id)->where('aktif', true)->exists();
    }

    public function create(array $data): BankSoal
    {
        return BankSoal::create($data);
    }

    public function update(BankSoal $bankSoal, array $data): BankSoal
    {
        $bankSoal->update($data);

        return $bankSoal->fresh();
    }

    public function delete(BankSoal $bankSoal): void
    {
        $bankSoal->delete();
    }
}
