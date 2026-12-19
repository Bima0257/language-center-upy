<?php

namespace App\Modules\DataInduk\Repositories;

use App\Models\Sertifikat;
use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class SertifikatRepository implements SertifikatRepositoryInterface
{
    public function paginateDenganFilter(array $filter = [], int $perPage = 10): LengthAwarePaginator
    {
        $sort = in_array($filter['sort'] ?? null, [
            'nomor_sertifikat',
            'diterbitkan_pada',
            'berlaku_hingga',
        ], true) ? $filter['sort'] : 'diterbitkan_pada';
        $direction = ($filter['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $this->queryDaftar($filter)
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginateUntukPengguna(string $penggunaId, int $perPage = 12): LengthAwarePaginator
    {
        return Sertifikat::query()
            ->select([
                'id',
                'sesi_ujian_id',
                'nomor_sertifikat',
                'diterbitkan_pada',
                'berlaku_hingga',
                'status',
            ])
            ->with([
                'sesiUjian:id,ujian_id,slot_ujian_id,skor_total,skor_total_maksimum',
                'sesiUjian.ujian:id,judul',
                'sesiUjian.slotUjian:id,periode_ujian_id',
                'sesiUjian.slotUjian.periodeUjian:id,ujian_id',
                'sesiUjian.slotUjian.periodeUjian.ujian:id,judul',
            ])
            ->whereHas(
                'sesiUjian',
                fn (Builder $query) => $query->where('pengguna_id', $penggunaId),
            )
            ->orderByDesc('diterbitkan_pada')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function temukanDenganRelasi(string $id): ?Sertifikat
    {
        return $this->queryDenganRelasi()->find($id);
    }

    public function temukanDenganToken(string $token): ?Sertifikat
    {
        return $this->queryDenganRelasi()->where('verifikasi_token', $token)->first();
    }

    public function temukanDenganNomor(string $nomor): ?Sertifikat
    {
        return $this->queryDenganRelasi()->where('nomor_sertifikat', $nomor)->first();
    }

    public function temukanUntukSesi(string $sesiUjianId): ?Sertifikat
    {
        return Sertifikat::where('sesi_ujian_id', $sesiUjianId)->first();
    }

    public function hitungUntukPengguna(string $penggunaId): int
    {
        return Sertifikat::query()
            ->where('status', 'aktif')
            ->whereDate('berlaku_hingga', '>=', now()->toDateString())
            ->whereHas('sesiUjian', fn (Builder $query) => $query->where('pengguna_id', $penggunaId))
            ->count();
    }

    public function hitungDiterbitkanBulanIni(): int
    {
        return Sertifikat::query()
            ->where('diterbitkan_pada', '>=', now()->startOfMonth())
            ->count();
    }

    /**
     * @return array<string, int>
     */
    public function jumlahPerProgramTes(): array
    {
        $programTesId = 'COALESCE(ujian_sesi.program_tes_id, ujian_slot.program_tes_id)';

        return Sertifikat::query()
            ->join('sesi_ujian', 'sesi_ujian.id', '=', 'sertifikat.sesi_ujian_id')
            ->leftJoin('ujian as ujian_sesi', 'ujian_sesi.id', '=', 'sesi_ujian.ujian_id')
            ->leftJoin('slot_ujian', 'slot_ujian.id', '=', 'sesi_ujian.slot_ujian_id')
            ->leftJoin('periode_ujian', 'periode_ujian.id', '=', 'slot_ujian.periode_ujian_id')
            ->leftJoin('ujian as ujian_slot', 'ujian_slot.id', '=', 'periode_ujian.ujian_id')
            ->selectRaw("{$programTesId} as program_tes_id, COUNT(*) as jumlah")
            ->groupByRaw($programTesId)
            ->pluck('jumlah', 'program_tes_id')
            ->mapWithKeys(fn ($jumlah, $id): array => [
                (string) $id => (int) $jumlah,
            ])
            ->all();
    }

    public function create(array $data): Sertifikat
    {
        return Sertifikat::create($data);
    }

    public function update(Sertifikat $sertifikat, array $data): Sertifikat
    {
        $sertifikat->update($data);

        return $sertifikat->fresh();
    }

    public function delete(Sertifikat $sertifikat): void
    {
        $sertifikat->delete();
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return Builder<Sertifikat>
     */
    private function queryDaftar(array $filter = []): Builder
    {
        $search = $filter['q'] ?? null;
        $status = $filter['f_status'] ?? null;
        $programTesId = $filter['f_program_tes_id'] ?? null;
        $ujianId = $filter['f_ujian_id'] ?? null;

        return Sertifikat::query()
            ->select([
                'id',
                'sesi_ujian_id',
                'nomor_sertifikat',
                'diterbitkan_pada',
                'berlaku_hingga',
                'status',
            ])
            ->with([
                'sesiUjian:id,pengguna_id,ujian_id,slot_ujian_id',
                'sesiUjian.pengguna:id,name,email',
                'sesiUjian.ujian:id,judul',
                'sesiUjian.slotUjian:id,periode_ujian_id',
                'sesiUjian.slotUjian.periodeUjian:id,ujian_id',
                'sesiUjian.slotUjian.periodeUjian.ujian:id,judul',
            ])
            ->when($search, function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('nomor_sertifikat', 'like', "%{$search}%")
                        ->orWhereHas('sesiUjian.pengguna', fn (Builder $userQuery) => $userQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('sesiUjian.ujian', fn (Builder $examQuery) => $examQuery
                            ->where('judul', 'like', "%{$search}%"))
                        ->orWhereHas('sesiUjian.slotUjian.periodeUjian.ujian', fn (Builder $examQuery) => $examQuery
                            ->where('judul', 'like', "%{$search}%"));
                });
            })
            ->when($status === 'aktif', fn (Builder $query) => $query
                ->where('status', 'aktif')
                ->whereDate('berlaku_hingga', '>=', now()->toDateString()))
            ->when($status === 'kadaluarsa', fn (Builder $query) => $query
                ->where('status', 'aktif')
                ->whereDate('berlaku_hingga', '<', now()->toDateString()))
            ->when($status === 'dicabut', fn (Builder $query) => $query
                ->where('status', 'dicabut'))
            ->when($programTesId, function (Builder $query) use ($programTesId): void {
                $query->where(function (Builder $query) use ($programTesId): void {
                    $query->whereHas('sesiUjian.ujian', fn (Builder $examQuery) => $examQuery
                        ->where('program_tes_id', $programTesId))
                        ->orWhereHas('sesiUjian.slotUjian.periodeUjian.ujian', fn (Builder $examQuery) => $examQuery
                            ->where('program_tes_id', $programTesId));
                });
            })
            ->when($ujianId, function (Builder $query) use ($ujianId): void {
                $query->whereHas('sesiUjian', fn (Builder $sessionQuery) => $sessionQuery
                    ->where('ujian_id', $ujianId)
                    ->orWhereHas('slotUjian.periodeUjian', fn (Builder $periodQuery) => $periodQuery
                        ->where('ujian_id', $ujianId)));
            });
    }

    /**
     * @return Builder<Sertifikat>
     */
    private function queryDenganRelasi(): Builder
    {
        return Sertifikat::query()->with([
            'sesiUjian.pengguna.profilPeserta.programStudi',
            'sesiUjian.pengguna.profilPeserta.fakultas',
            'sesiUjian.ujian.programTes',
            'sesiUjian.slotUjian.periodeUjian.ujian.programTes',
        ]);
    }
}
