<?php

namespace App\Modules\Laporan\Repositories;

use App\Models\SesiUjian;
use App\Modules\Laporan\Repositories\Contracts\LaporanRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class LaporanRepository implements LaporanRepositoryInterface
{
    public function queryIntegritas(array $filter = []): Builder
    {
        return $this->queryLaporan($filter, 'created_at');
    }

    public function queryHasil(array $filter = []): Builder
    {
        return $this->queryLaporan($filter, 'dimulai_pada');
    }

    public function paginateIntegritas(array $filter = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->queryIntegritas($filter)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginateHasil(array $filter = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->queryHasil($filter)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return Builder<SesiUjian>
     */
    private function queryLaporan(array $filter, string $kolomTanggal): Builder
    {
        $search = $filter['q'] ?? null;
        $programTesId = $filter['program_tes_id'] ?? null;
        $ujianId = $filter['ujian_id'] ?? null;
        $periodeUjianId = $filter['periode_ujian_id'] ?? null;
        $status = $filter['status'] ?? null;
        $pelaksanaan = $filter['pelaksanaan'] ?? null;
        $tanggalMulai = $filter['tanggal_mulai'] ?? null;
        $tanggalSelesai = $filter['tanggal_selesai'] ?? null;
        $sort = in_array($filter['sort'] ?? null, [
            'created_at',
            'dimulai_pada',
            'diserahkan_pada',
            'skor_total',
            'jumlah_pelanggaran',
            'status',
        ], true) ? $filter['sort'] : $kolomTanggal;
        $direction = ($filter['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return SesiUjian::query()
            ->select([
                'id',
                'ujian_id',
                'slot_ujian_id',
                'pengguna_id',
                'status',
                'dimulai_pada',
                'diserahkan_pada',
                'skor_total',
                'skor_total_maksimum',
                'tingkat_cefr',
                'label_tingkat',
                'lulus',
                'status_tinjauan',
                'jumlah_pelanggaran',
                'created_at',
            ])
            ->with([
                'pengguna:id,name,email',
                'pengguna.profilPeserta:id,pengguna_id,jenis_peserta,nomor_identitas',
                'ujian:id,judul,program_tes_id',
                'ujian.programTes:id,nama',
                'slotUjian:id,periode_ujian_id',
                'slotUjian.periodeUjian:id,ujian_id',
                'slotUjian.periodeUjian.ujian:id,judul,program_tes_id',
                'slotUjian.periodeUjian.ujian.programTes:id,nama',
            ])
            ->when($search, function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereHas('pengguna', fn (Builder $userQuery) => $userQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('ujian', fn (Builder $examQuery) => $examQuery
                            ->where('judul', 'like', "%{$search}%"))
                        ->orWhereHas('slotUjian.periodeUjian.ujian', fn (Builder $examQuery) => $examQuery
                            ->where('judul', 'like', "%{$search}%"));
                });
            })
            ->when($programTesId, function (Builder $query) use ($programTesId): void {
                $query->where(function (Builder $query) use ($programTesId): void {
                    $query->whereHas('ujian', fn (Builder $examQuery) => $examQuery
                        ->where('program_tes_id', $programTesId))
                        ->orWhereHas('slotUjian.periodeUjian.ujian', fn (Builder $examQuery) => $examQuery
                            ->where('program_tes_id', $programTesId));
                });
            })
            ->when($ujianId, function (Builder $query) use ($ujianId): void {
                $query->where(function (Builder $query) use ($ujianId): void {
                    $query->where('ujian_id', $ujianId)
                        ->orWhereHas('slotUjian.periodeUjian', fn (Builder $periodQuery) => $periodQuery
                            ->where('ujian_id', $ujianId));
                });
            })
            ->when($periodeUjianId, fn (Builder $query) => $query->whereHas(
                'slotUjian',
                fn (Builder $slotQuery) => $slotQuery->where('periode_ujian_id', $periodeUjianId),
            ))
            ->when($pelaksanaan, function (Builder $query) use ($pelaksanaan): void {
                $query->where(function (Builder $query) use ($pelaksanaan): void {
                    $query->whereHas('ujian', fn (Builder $examQuery) => $examQuery
                        ->where('pelaksanaan', $pelaksanaan))
                        ->orWhereHas('slotUjian.periodeUjian.ujian', fn (Builder $examQuery) => $examQuery
                            ->where('pelaksanaan', $pelaksanaan));
                });
            })
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($tanggalMulai, fn (Builder $query) => $query->whereDate($kolomTanggal, '>=', $tanggalMulai))
            ->when($tanggalSelesai, fn (Builder $query) => $query->whereDate($kolomTanggal, '<=', $tanggalSelesai))
            ->orderBy($sort, $direction)
            ->orderBy('id');
    }
}
