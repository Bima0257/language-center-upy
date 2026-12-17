<?php

namespace App\Modules\Laporan\Repositories;

use App\Enums\StatusSesi;
use App\Models\SesiUjian;
use App\Modules\Laporan\Repositories\Contracts\LaporanRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LaporanRepository implements LaporanRepositoryInterface
{
    public function queryIntegritas(array $filter = []): Builder
    {
        return $this->queryLaporan($filter, 'created_at');
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return Collection<int, SesiUjian>
     */
    public function ambilSesiUntukCetak(array $filter = []): Collection
    {
        return $this->queryLaporan($filter, 'created_at', true)->get();
    }

    public function queryHasil(array $filter = []): Builder
    {
        return $this->queryLaporan($filter, 'dimulai_pada', hanyaStatusFinal: true);
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return Collection<int, SesiUjian>
     */
    public function ambilHasilUntukCetak(array $filter = []): Collection
    {
        return $this->queryLaporan($filter, 'dimulai_pada', true, true)->get();
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, array{jumlah_peserta: int, jumlah_hasil: int}>
     */
    public function ringkasanHasilPerProgramTes(array $filter = []): array
    {
        return $this->queryHasil($filter)
            ->reorder()
            ->setEagerLoads([])
            ->select([
                DB::raw('COALESCE(ujian_sesi.program_tes_id, ujian_periode.program_tes_id) as program_tes_id'),
                DB::raw('COUNT(DISTINCT sesi_ujian.pengguna_id) as jumlah_peserta'),
                DB::raw('COUNT(sesi_ujian.id) as jumlah_hasil'),
            ])
            ->leftJoin('ujian as ujian_sesi', 'ujian_sesi.id', '=', 'sesi_ujian.ujian_id')
            ->leftJoin('slot_ujian as slot_ringkasan', 'slot_ringkasan.id', '=', 'sesi_ujian.slot_ujian_id')
            ->leftJoin('periode_ujian as periode_ringkasan', 'periode_ringkasan.id', '=', 'slot_ringkasan.periode_ujian_id')
            ->leftJoin('ujian as ujian_periode', 'ujian_periode.id', '=', 'periode_ringkasan.ujian_id')
            ->groupByRaw('COALESCE(ujian_sesi.program_tes_id, ujian_periode.program_tes_id)')
            ->get()
            ->mapWithKeys(fn (SesiUjian $row): array => [
                (string) $row->getAttribute('program_tes_id') => [
                    'jumlah_peserta' => (int) $row->getAttribute('jumlah_peserta'),
                    'jumlah_hasil' => (int) $row->getAttribute('jumlah_hasil'),
                ],
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, array{jumlah_peserta: int, jumlah_sesi: int}>
     */
    public function ringkasanSesiPerProgramTes(array $filter = []): array
    {
        return $this->queryIntegritas($filter)
            ->reorder()
            ->setEagerLoads([])
            ->select([
                DB::raw('COALESCE(ujian_sesi.program_tes_id, ujian_periode.program_tes_id) as program_tes_id'),
                DB::raw('COUNT(DISTINCT sesi_ujian.pengguna_id) as jumlah_peserta'),
                DB::raw('COUNT(sesi_ujian.id) as jumlah_sesi'),
            ])
            ->leftJoin('ujian as ujian_sesi', 'ujian_sesi.id', '=', 'sesi_ujian.ujian_id')
            ->leftJoin('slot_ujian as slot_ringkasan', 'slot_ringkasan.id', '=', 'sesi_ujian.slot_ujian_id')
            ->leftJoin('periode_ujian as periode_ringkasan', 'periode_ringkasan.id', '=', 'slot_ringkasan.periode_ujian_id')
            ->leftJoin('ujian as ujian_periode', 'ujian_periode.id', '=', 'periode_ringkasan.ujian_id')
            ->groupByRaw('COALESCE(ujian_sesi.program_tes_id, ujian_periode.program_tes_id)')
            ->get()
            ->mapWithKeys(fn (SesiUjian $row): array => [
                (string) $row->getAttribute('program_tes_id') => [
                    'jumlah_peserta' => (int) $row->getAttribute('jumlah_peserta'),
                    'jumlah_sesi' => (int) $row->getAttribute('jumlah_sesi'),
                ],
            ])
            ->all();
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
    private function queryLaporan(
        array $filter,
        string $kolomTanggal,
        bool $untukCetak = false,
        bool $hanyaStatusFinal = false,
    ): Builder {
        $search = $filter['q'] ?? null;
        $programTesId = $filter['program_tes_id'] ?? null;
        $ujianId = $filter['ujian_id'] ?? null;
        $periodeUjianId = $filter['periode_ujian_id'] ?? null;
        $status = $filter['status'] ?? null;
        $kelulusan = $filter['kelulusan'] ?? null;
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
                ...($untukCetak ? ['skor_membaca', 'skor_menyimak', 'deskripsi_tingkat'] : []),
            ])
            ->with($untukCetak ? [
                'pengguna:id,name,email',
                'pengguna.profilPeserta:id,pengguna_id,jenis_peserta,nomor_identitas,fakultas_id,program_studi_id',
                'pengguna.profilPeserta.fakultas:id,nama',
                'pengguna.profilPeserta.programStudi:id,nama',
                'ujian:id,judul,program_tes_id',
                'ujian.programTes:id,nama',
                'ujian.programTes.section:id,program_tes_id,kode,nama,urutan,system_key',
                'slotUjian:id,periode_ujian_id',
                'slotUjian.periodeUjian:id,ujian_id,judul',
                'slotUjian.periodeUjian.ujian:id,judul,program_tes_id',
                'slotUjian.periodeUjian.ujian.programTes:id,nama',
                'slotUjian.periodeUjian.ujian.programTes.section:id,program_tes_id,kode,nama,urutan,system_key',
                'hasilPenilaian:id,sesi_ujian_id,section_id,skor_skala,jumlah_benar,jumlah_soal',
                'hasilPenilaian.section:id,kode,nama,urutan,system_key',
            ] : [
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
            ->when($status, fn (Builder $query) => $query->where('sesi_ujian.status', $status))
            ->when($kelulusan, function (Builder $query) use ($kelulusan): void {
                $query->where(function (Builder $query): void {
                    $query->whereNull('sesi_ujian.status_tinjauan')
                        ->orWhere('sesi_ujian.status_tinjauan', '!=', 'tidak_sah');
                })->where('sesi_ujian.lulus', $kelulusan === 'lulus');
            })
            ->when(
                $hanyaStatusFinal,
                fn (Builder $query) => $query->whereIn('sesi_ujian.status', [
                    StatusSesi::SUBMITTED,
                    StatusSesi::TERMINATED,
                ]),
            )
            ->when($tanggalMulai, fn (Builder $query) => $query->whereDate('sesi_ujian.'.$kolomTanggal, '>=', $tanggalMulai))
            ->when($tanggalSelesai, fn (Builder $query) => $query->whereDate('sesi_ujian.'.$kolomTanggal, '<=', $tanggalSelesai))
            ->orderBy('sesi_ujian.'.$sort, $direction)
            ->orderBy('sesi_ujian.id');
    }
}
