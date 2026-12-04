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
        $search = $filter['q'] ?? null;
        $programTesId = $filter['program_tes_id'] ?? null;
        $ujianId = $filter['ujian_id'] ?? null;
        $status = $filter['status'] ?? null;
        $tanggalMulai = $filter['tanggal_mulai'] ?? null;
        $tanggalSelesai = $filter['tanggal_selesai'] ?? null;
        $sort = in_array($filter['sort'] ?? null, [
            'created_at',
            'skor_total',
            'jumlah_pelanggaran',
            'status',
        ], true) ? $filter['sort'] : 'created_at';
        $direction = ($filter['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return SesiUjian::query()
            ->with([
                'pengguna.profilPeserta',
                'ujian.programTes',
                'slotUjian.periodeUjian.ujian.programTes',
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
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($tanggalMulai, fn (Builder $query) => $query->whereDate('created_at', '>=', $tanggalMulai))
            ->when($tanggalSelesai, fn (Builder $query) => $query->whereDate('created_at', '<=', $tanggalSelesai))
            ->orderBy($sort, $direction)
            ->orderBy('id');
    }

    public function paginateIntegritas(array $filter = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->queryIntegritas($filter)
            ->paginate($perPage)
            ->withQueryString();
    }
}
