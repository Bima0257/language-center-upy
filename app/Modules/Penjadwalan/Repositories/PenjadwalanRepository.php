<?php

namespace App\Modules\Penjadwalan\Repositories;

use App\Enums\LingkupUjian;
use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\SlotUjian;
use App\Modules\Penjadwalan\Repositories\Contracts\PenjadwalanRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class PenjadwalanRepository implements PenjadwalanRepositoryInterface
{
    private const ALLOWED_PER_PAGE = [15, 25, 50, 100];

    private const ALLOWED_SORTS = ['judul', 'tanggal_mulai', 'tanggal_selesai', 'slot_ujian_count', 'aktif'];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateSemua(
        array $filters = [],
        int $perPage = 15,
        ?string $programTesId = null,
        ?string $ujianId = null,
    ): LengthAwarePaginator {
        $search = $filters['search'] ?? null;
        $aktif = $filters['aktif'] ?? null;
        $sort = $filters['sort'] ?? 'tanggal_mulai';
        $dir = ($filters['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        if (! in_array($perPage, self::ALLOWED_PER_PAGE, true)) {
            $perPage = 15;
        }

        if (! in_array($sort, self::ALLOWED_SORTS, true)) {
            $sort = 'tanggal_mulai';
        }

        return PeriodeUjian::with('ujian.programTes')
            ->when($programTesId !== null, fn ($query) => $query->whereHas(
                'ujian',
                fn ($ujian) => $ujian->where('program_tes_id', $programTesId),
            ))
            ->when($ujianId !== null, fn ($query) => $query->where('ujian_id', $ujianId))
            ->when(filled($search), function ($query) use ($search): void {
                $query->where(function ($searchQuery) use ($search): void {
                    $searchQuery->where('judul', 'like', "%{$search}%")
                        ->orWhereHas('ujian', fn ($ujianQuery) => $ujianQuery->where('judul', 'like', "%{$search}%"));
                });
            })
            ->when($aktif !== null && $aktif !== '', fn ($query) => $query->where(
                'aktif',
                filter_var($aktif, FILTER_VALIDATE_BOOLEAN),
            ))
            ->withCount('slotUjian')
            ->orderBy($sort, $dir)
            ->when($sort !== 'tanggal_mulai', fn ($query) => $query->orderByDesc('tanggal_mulai'))
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginatorKosong(int $perPage = 15): LengthAwarePaginator
    {
        return PeriodeUjian::query()
            ->whereRaw('1 = 0')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return \Illuminate\Support\Collection<string, int>
     */
    public function jumlahPeriodePerProgramTes(): \Illuminate\Support\Collection
    {
        return PeriodeUjian::query()
            ->join('ujian', 'ujian.id', '=', 'periode_ujian.ujian_id')
            ->select('ujian.program_tes_id')
            ->selectRaw('COUNT(periode_ujian.id) AS jumlah_periode')
            ->groupBy('ujian.program_tes_id')
            ->pluck('jumlah_periode', 'ujian.program_tes_id');
    }

    /**
     * @return \Illuminate\Support\Collection<string, int>
     */
    public function jumlahPeriodePerUjian(?string $programTesId = null): \Illuminate\Support\Collection
    {
        return PeriodeUjian::query()
            ->join('ujian', 'ujian.id', '=', 'periode_ujian.ujian_id')
            ->when($programTesId !== null, fn ($query) => $query->where('ujian.program_tes_id', $programTesId))
            ->select('periode_ujian.ujian_id')
            ->selectRaw('COUNT(periode_ujian.id) AS jumlah_periode')
            ->groupBy('periode_ujian.ujian_id')
            ->pluck('jumlah_periode', 'periode_ujian.ujian_id');
    }

    public function findOrFail(string $id): PeriodeUjian
    {
        return PeriodeUjian::with('ujian')->findOrFail($id);
    }

    public function semuaAktifDenganUjian(): Collection
    {
        return PeriodeUjian::with('ujian.programTes')
            ->where('aktif', true)
            ->orderByDesc('tanggal_mulai')
            ->orderBy('judul')
            ->get();
    }

    public function semuaDenganUjian(): Collection
    {
        return PeriodeUjian::with('ujian.programTes')
            ->orderByDesc('tanggal_mulai')
            ->orderBy('judul')
            ->get();
    }

    public function semuaAktifUntukPendaftaran(
        ?string $kecualiPeriodePendaftaranId = null,
        ?string $programTesId = null,
    ): Collection {
        return PeriodeUjian::query()
            ->where('aktif', true)
            ->whereHas('ujian', fn ($query) => $query
                ->where('aktif', true)
                ->where('mode', ModeUjian::OFFICIAL))
            ->when($programTesId !== null, fn ($query) => $query->whereHas(
                'ujian',
                fn ($ujian) => $ujian->where('program_tes_id', $programTesId),
            ))
            ->whereDoesntHave('periodePendaftaran', function ($query) use ($kecualiPeriodePendaftaranId): void {
                $query->when($kecualiPeriodePendaftaranId, fn ($query) => $query->where('id', '!=', $kecualiPeriodePendaftaranId));
            })
            ->with('ujian.programTes')
            ->orderBy('tanggal_mulai')
            ->orderBy('judul')
            ->get();
    }

    public function semuaAktifDenganUjianDanSlot(?string $programStudiId = null): Collection
    {
        return PeriodeUjian::query()
            ->select(['id', 'ujian_id', 'judul', 'tanggal_mulai', 'tanggal_selesai', 'aktif'])
            ->where('aktif', true)
            ->whereHas('ujian', function (Builder $query) use ($programStudiId): void {
                $query->where('aktif', true)
                    ->where('mode', ModeUjian::OFFICIAL);

                if ($programStudiId !== null) {
                    $query->where(function (Builder $scope) use ($programStudiId): void {
                        $scope->where('lingkup', LingkupUjian::UMUM)
                            ->orWhere(fn (Builder $inner) => $inner
                                ->where('lingkup', LingkupUjian::PRODI)
                                ->whereHas(
                                    'programStudi',
                                    fn (Builder $pivot) => $pivot->where('program_studi_id', $programStudiId),
                                ));
                    });
                }
            })
            ->with([
                'ujian:id,program_tes_id,judul,deskripsi,durasi_menit,mode,pelaksanaan,lingkup,aktif',
                'ujian.programTes:id,kode,nama',
                'ujian.programStudi:id,nama',
                'periodePendaftaran:id,periode_ujian_id,nama,tanggal_dibuka,jam_dibuka,tanggal_ditutup,jam_ditutup,aktif,catatan',
                'slotUjian' => fn ($query) => $query
                    ->select([
                        'id',
                        'periode_ujian_id',
                        'tanggal',
                        'waktu_mulai',
                        'waktu_selesai',
                        'toleransi_keterlambatan_menit',
                        'kapasitas_peserta',
                        'aktif',
                    ])
                    ->where('aktif', true)
                    ->withCount([
                        'pendaftaranUjian as pendaftaran_disetujui_count' => fn ($pendaftaranQuery) => $pendaftaranQuery->where(
                            'status',
                            StatusPendaftaranUjian::APPROVED,
                        ),
                    ])
                    ->orderBy('tanggal')
                    ->orderBy('waktu_mulai'),
            ])
            ->orderBy('tanggal_mulai')
            ->orderBy('judul')
            ->get();
    }

    public function slotMendatang(int $batas = 5): Collection
    {
        $sekarang = now();
        $tanggalSekarang = $sekarang->toDateString();
        $jamSekarang = $sekarang->format('H:i:s');

        return SlotUjian::query()
            ->with(['periodeUjian.ujian.programTes'])
            ->withCount([
                'pendaftaranUjian as pendaftaran_disetujui_count' => fn (Builder $query) => $query
                    ->where('status', StatusPendaftaranUjian::APPROVED),
            ])
            ->where('aktif', true)
            ->where(function (Builder $query) use ($tanggalSekarang, $jamSekarang): void {
                $query->whereDate('tanggal', '>', $tanggalSekarang)
                    ->orWhere(function (Builder $query) use ($tanggalSekarang, $jamSekarang): void {
                        $query->whereDate('tanggal', $tanggalSekarang)
                            ->whereTime('waktu_selesai', '>=', $jamSekarang);
                    });
            })
            ->whereHas('periodeUjian', fn (Builder $query) => $query
                ->where('aktif', true)
                ->whereHas('ujian', fn (Builder $ujianQuery) => $ujianQuery
                    ->where('aktif', true)
                    ->whereHas('programTes', fn (Builder $programQuery) => $programQuery->where('aktif', true))))
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai')
            ->limit($batas)
            ->get();
    }

    public function slotLandingPublik(int $batas = 5): Collection
    {
        $sekarang = now();
        $tanggalSekarang = $sekarang->toDateString();
        $jamSekarang = $sekarang->format('H:i:s');

        return SlotUjian::query()
            ->with([
                'periodeUjian:id,ujian_id,judul,tanggal_mulai,tanggal_selesai,aktif',
                'periodeUjian.ujian:id,program_tes_id,judul,mode,lingkup,aktif',
                'periodeUjian.ujian.programTes:id,kode,nama,aktif',
                'periodeUjian.periodePendaftaran:id,periode_ujian_id,nama,tanggal_dibuka,jam_dibuka,tanggal_ditutup,jam_ditutup,aktif',
            ])
            ->withCount([
                'pendaftaranUjian as pendaftaran_aktif_count' => fn (Builder $query) => $query
                    ->whereIn('status', [
                        StatusPendaftaranUjian::PENDING,
                        StatusPendaftaranUjian::APPROVED,
                    ]),
            ])
            ->where('aktif', true)
            ->where(function (Builder $query) use ($tanggalSekarang, $jamSekarang): void {
                $query->whereDate('tanggal', '>', $tanggalSekarang)
                    ->orWhere(function (Builder $query) use ($tanggalSekarang, $jamSekarang): void {
                        $query->whereDate('tanggal', $tanggalSekarang)
                            ->whereTime('waktu_mulai', '>', $jamSekarang);
                    });
            })
            ->whereHas('periodeUjian', function (Builder $query): void {
                $query->where('aktif', true)
                    ->whereHas('ujian', fn (Builder $query) => $query
                        ->where('aktif', true)
                        ->where('mode', ModeUjian::OFFICIAL)
                        ->where('lingkup', LingkupUjian::UMUM)
                        ->whereHas('programTes', fn (Builder $query) => $query->where('aktif', true)))
                    ->whereHas('periodePendaftaran', fn (Builder $query) => $query->where('aktif', true));
            })
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai')
            ->limit($batas)
            ->get();
    }

    public function create(array $data): PeriodeUjian
    {
        return PeriodeUjian::create($data);
    }

    public function update(PeriodeUjian $periode, array $data): PeriodeUjian
    {
        $periode->update($data);

        return $periode->fresh();
    }

    public function delete(PeriodeUjian $periode): void
    {
        $periode->delete();
    }

    public function memilikiSlot(PeriodeUjian $periode): bool
    {
        return $periode->slotUjian()->exists();
    }

    public function memilikiSesiUntukPeriodeUjian(string $periodeUjianId): bool
    {
        return PeriodeUjian::query()
            ->whereKey($periodeUjianId)
            ->whereHas('slotUjian.sesiUjian')
            ->exists();
    }

    public function memilikiTanggalTumpangTindih(string $ujianId, Carbon $tanggalMulai, Carbon $tanggalSelesai, ?string $kecualiId = null): bool
    {
        return PeriodeUjian::query()
            ->where('ujian_id', $ujianId)
            ->where('aktif', true)
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->where('tanggal_mulai', '<=', $tanggalSelesai->toDateString())
            ->where('tanggal_selesai', '>=', $tanggalMulai->toDateString())
            ->lockForUpdate()
            ->first(['id']) !== null;
    }
}
