<?php

namespace App\Modules\PendaftaranUjian\Repositories;

use App\Models\PeriodePendaftaranUjian;
use App\Modules\PendaftaranUjian\Repositories\Contracts\PeriodePendaftaranUjianRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PeriodePendaftaranUjianRepository implements PeriodePendaftaranUjianRepositoryInterface
{
    private const ALLOWED_PER_PAGE = [15, 25, 50, 100];

    private const ALLOWED_SORTS = ['nama', 'tanggal_dibuka', 'tanggal_ditutup', 'created_at', 'slot_ujian_count'];

    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $sort = $filters['sort'] ?? 'created_at';
        $dir = ($filters['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        if (! in_array($perPage, self::ALLOWED_PER_PAGE, true)) {
            $perPage = 15;
        }

        if (! in_array($sort, self::ALLOWED_SORTS, true)) {
            $sort = 'created_at';
        }

        return $this->queryDenganRelasi()
            ->when($filters['search'] ?? null, function ($query, $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('nama', 'like', "%{$search}%")
                        ->orWhereHas('periodeUjian', fn ($periodeQuery) => $periodeQuery->where('judul', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, function ($query, $status): void {
                $tanggalHariIni = now()->toDateString();
                $jamSekarang = now()->format('H:i:s');
                $query->where(function ($query) use ($status, $tanggalHariIni, $jamSekarang): void {
                    if ($status === 'inactive') {
                        $query->where('aktif', false);
                    } elseif ($status === 'upcoming') {
                        $query->where('aktif', true)->where(function ($query) use ($tanggalHariIni, $jamSekarang): void {
                            $query->whereDate('tanggal_dibuka', '>', $tanggalHariIni)
                                ->orWhere(function ($query) use ($tanggalHariIni, $jamSekarang): void {
                                    $query->whereDate('tanggal_dibuka', $tanggalHariIni)
                                        ->whereTime('jam_dibuka', '>', $jamSekarang);
                                });
                        });
                    } elseif ($status === 'open') {
                        $query->where('aktif', true)
                            ->where(function ($query) use ($tanggalHariIni, $jamSekarang): void {
                                $query->whereDate('tanggal_dibuka', '<', $tanggalHariIni)
                                    ->orWhere(function ($query) use ($tanggalHariIni, $jamSekarang): void {
                                        $query->whereDate('tanggal_dibuka', $tanggalHariIni)
                                            ->whereTime('jam_dibuka', '<=', $jamSekarang);
                                    });
                            })
                            ->where(function ($query) use ($tanggalHariIni, $jamSekarang): void {
                                $query->whereDate('tanggal_ditutup', '>', $tanggalHariIni)
                                    ->orWhere(function ($query) use ($tanggalHariIni, $jamSekarang): void {
                                        $query->whereDate('tanggal_ditutup', $tanggalHariIni)
                                            ->whereTime('jam_ditutup', '>=', $jamSekarang);
                                    });
                            });
                    } elseif ($status === 'closed') {
                        $query->where(function ($query) use ($tanggalHariIni, $jamSekarang): void {
                            $query->where('aktif', false)
                                ->orWhere(function ($query) use ($tanggalHariIni, $jamSekarang): void {
                                    $query->whereDate('tanggal_ditutup', '<', $tanggalHariIni)
                                        ->orWhere(function ($query) use ($tanggalHariIni, $jamSekarang): void {
                                            $query->whereDate('tanggal_ditutup', $tanggalHariIni)
                                                ->whereTime('jam_ditutup', '<', $jamSekarang);
                                        });
                                });
                        });
                    }
                });
            })
            ->when($filters['program_tes_id'] ?? null, function ($query, $programTesId): void {
                $query->whereHas(
                    'periodeUjian.ujian',
                    fn ($ujianQuery) => $ujianQuery->where('program_tes_id', $programTesId),
                );
            })
            ->when($sort === 'tanggal_dibuka', fn ($query) => $query
                ->orderBy('tanggal_dibuka', $dir)
                ->orderBy('jam_dibuka', $dir))
            ->when($sort === 'tanggal_ditutup', fn ($query) => $query
                ->orderBy('tanggal_ditutup', $dir)
                ->orderBy('jam_ditutup', $dir))
            ->when(! in_array($sort, ['tanggal_dibuka', 'tanggal_ditutup'], true), fn ($query) => $query->orderBy($sort, $dir))
            ->when($sort !== 'created_at', fn ($query) => $query->orderByDesc('created_at'))
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginatorKosong(int $perPage = 15): LengthAwarePaginator
    {
        return PeriodePendaftaranUjian::query()
            ->whereRaw('1 = 0')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Collection<string, int>
     */
    public function jumlahPeriodePerProgramTes(): Collection
    {
        return PeriodePendaftaranUjian::query()
            ->join('periode_ujian', 'periode_ujian.id', '=', 'periode_pendaftaran_ujian.periode_ujian_id')
            ->join('ujian', 'ujian.id', '=', 'periode_ujian.ujian_id')
            ->select('ujian.program_tes_id')
            ->selectRaw('COUNT(periode_pendaftaran_ujian.id) AS jumlah_periode_pendaftaran')
            ->groupBy('ujian.program_tes_id')
            ->pluck('jumlah_periode_pendaftaran', 'ujian.program_tes_id');
    }

    public function temukan(string $id): PeriodePendaftaranUjian
    {
        return $this->queryDenganRelasi()
            ->with([
                'slotUjian' => fn ($query) => $query->withCount(['sesiUjian', 'pendaftaranUjian']),
            ])
            ->findOrFail($id);
    }

    public function temukanUntukPeriodeUjian(string $periodeUjianId, ?string $kecualiId = null): ?PeriodePendaftaranUjian
    {
        return PeriodePendaftaranUjian::query()
            ->where('periode_ujian_id', $periodeUjianId)
            ->when($kecualiId, fn ($query) => $query->where('id', '!=', $kecualiId))
            ->first();
    }

    public function buat(array $data): PeriodePendaftaranUjian
    {
        return PeriodePendaftaranUjian::create($data);
    }

    public function perbarui(PeriodePendaftaranUjian $periodePendaftaran, array $data): PeriodePendaftaranUjian
    {
        $periodePendaftaran->update($data);

        return $periodePendaftaran->fresh($this->relasi());
    }

    public function hapus(PeriodePendaftaranUjian $periodePendaftaran): void
    {
        $periodePendaftaran->delete();
    }

    /**
     * @return Builder<PeriodePendaftaranUjian>
     */
    private function queryDenganRelasi(): Builder
    {
        return PeriodePendaftaranUjian::query()->with($this->relasi())->withCount('slotUjian');
    }

    /**
     * @return array<int, string>
     */
    private function relasi(): array
    {
        return ['periodeUjian.ujian.programTes'];
    }
}
