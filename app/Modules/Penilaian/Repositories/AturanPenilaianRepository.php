<?php

namespace App\Modules\Penilaian\Repositories;

use App\Models\AturanPenilaian;
use App\Models\Soal;
use App\Modules\Penilaian\Repositories\Contracts\AturanPenilaianRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class AturanPenilaianRepository implements AturanPenilaianRepositoryInterface
{
    /**
     * @return Collection<int, AturanPenilaian>
     */
    public function semuaUntukSkema(string $skemaPenilaianId): Collection
    {
        return AturanPenilaian::where('skema_penilaian_id', $skemaPenilaianId)
            ->orderBy('kode_section')
            ->get();
    }

    public function findForSection(string $skemaPenilaianId, string $sectionId): ?AturanPenilaian
    {
        return AturanPenilaian::where('skema_penilaian_id', $skemaPenilaianId)
            ->where('section_id', $sectionId)
            ->first();
    }

    public function updateOrCreate(
        string $skemaPenilaianId,
        string $sectionId,
        array $data,
    ): AturanPenilaian {
        return AturanPenilaian::updateOrCreate(
            [
                'skema_penilaian_id' => $skemaPenilaianId,
                'section_id' => $sectionId,
            ],
            $data + [
                'skema_penilaian_id' => $skemaPenilaianId,
                'section_id' => $sectionId,
            ],
        );
    }

    /**
     * @return array<string, int>
     */
    public function jumlahSoalMaksimumPerSection(string $programTesId): array
    {
        return Soal::query()
            ->join('bank_soal', 'bank_soal.id', '=', 'soal.bank_soal_id')
            ->where('bank_soal.program_tes_id', $programTesId)
            ->where('bank_soal.aktif', true)
            ->selectRaw('soal.section_id, soal.bank_soal_id, COUNT(*) as jumlah')
            ->groupBy('soal.section_id', 'soal.bank_soal_id')
            ->get()
            ->groupBy('section_id')
            ->map(fn ($baris): int => (int) $baris->max('jumlah'))
            ->all();
    }
}
