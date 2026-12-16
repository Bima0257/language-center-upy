<?php

namespace App\Modules\PendaftaranUjian\Repositories;

use App\Enums\ModeUjian;
use App\Enums\PelaksanaanUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Models\PendaftaranUjian;
use App\Models\SlotUjian;
use App\Modules\PendaftaranUjian\Repositories\Contracts\PendaftaranUjianRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class PendaftaranUjianRepository implements PendaftaranUjianRepositoryInterface
{
    public function temukan(string $id): PendaftaranUjian
    {
        return $this->queryDenganRelasi()->findOrFail($id);
    }

    public function temukanUntukPengguna(string $id, string $penggunaId): PendaftaranUjian
    {
        return $this->queryDenganRelasi()
            ->where('pengguna_id', $penggunaId)
            ->findOrFail($id);
    }

    public function temukanUntukPenggunaUntukUpdate(string $id, string $penggunaId): PendaftaranUjian
    {
        return $this->queryDenganRelasi()
            ->where('pengguna_id', $penggunaId)
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function riwayatUntukPengguna(string $penggunaId, int $perPage = 15): LengthAwarePaginator
    {
        return PendaftaranUjian::query()
            ->select(['id', 'slot_ujian_id', 'status', 'catatan_admin', 'created_at'])
            ->with([
                'slotUjian:id,periode_ujian_id,tanggal,waktu_mulai,waktu_selesai',
                'slotUjian.periodeUjian:id,ujian_id,judul',
                'slotUjian.periodeUjian.ujian:id,judul,program_tes_id',
                'slotUjian.periodeUjian.ujian.programTes:id,kode,nama',
            ])
            ->where('pengguna_id', $penggunaId)
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function jadwalMendatangUntukPengguna(string $penggunaId, int $batas = 3): Collection
    {
        return PendaftaranUjian::query()
            ->select('pendaftaran_ujian.*')
            ->join('slot_ujian', 'slot_ujian.id', '=', 'pendaftaran_ujian.slot_ujian_id')
            ->with([
                'slotUjian:id,periode_ujian_id,tanggal,waktu_mulai,waktu_selesai',
                'slotUjian.periodeUjian:id,ujian_id,judul',
                'slotUjian.periodeUjian.ujian:id,judul,program_tes_id',
                'slotUjian.periodeUjian.ujian.programTes:id,kode,nama',
            ])
            ->where('pendaftaran_ujian.pengguna_id', $penggunaId)
            ->whereIn('pendaftaran_ujian.status', [
                StatusPendaftaranUjian::PENDING,
                StatusPendaftaranUjian::APPROVED,
            ])
            ->where(function (Builder $query): void {
                $query->whereDate('slot_ujian.tanggal', '>', now()->toDateString())
                    ->orWhere(function (Builder $query): void {
                        $query->whereDate('slot_ujian.tanggal', now()->toDateString())
                            ->whereTime('slot_ujian.waktu_selesai', '>=', now()->format('H:i:s'));
                    });
            })
            ->orderBy('slot_ujian.tanggal')
            ->orderBy('slot_ujian.waktu_mulai')
            ->limit($batas)
            ->get();
    }

    public function pendaftaranUntukPengingat(string $tanggal): Collection
    {
        return PendaftaranUjian::query()
            ->with([
                'slotUjian:id,periode_ujian_id,tanggal,waktu_mulai,waktu_selesai',
                'slotUjian.periodeUjian:id,ujian_id,judul',
                'slotUjian.periodeUjian.ujian:id,judul',
            ])
            ->where('status', StatusPendaftaranUjian::APPROVED)
            ->whereHas('slotUjian', function (Builder $query) use ($tanggal): void {
                $query->whereDate('tanggal', $tanggal)
                    ->where('aktif', true)
                    ->whereHas('periodeUjian', function (Builder $periodeQuery): void {
                        $periodeQuery->where('aktif', true)
                            ->whereHas('ujian', fn (Builder $ujianQuery) => $ujianQuery->where('aktif', true));
                    });
            })
            ->get();
    }

    public function temukanUntukSlotDanPengguna(string $slotUjianId, string $penggunaId): ?PendaftaranUjian
    {
        return $this->queryDenganRelasi()
            ->where('slot_ujian_id', $slotUjianId)
            ->where('pengguna_id', $penggunaId)
            ->first();
    }

    public function temukanDenganBuktiPembayaran(string $path): ?PendaftaranUjian
    {
        return PendaftaranUjian::query()
            ->where('lokasi_bukti_pembayaran', $path)
            ->first();
    }

    public function retakeUntukSesi(string $sesiUjianId): Collection
    {
        return PendaftaranUjian::query()
            ->with(['slotUjian.periodeUjian.ujian'])
            ->where('retake_dari_sesi_id', $sesiUjianId)
            ->get();
    }

    public function temukanUntukUpdate(string $id): PendaftaranUjian
    {
        return PendaftaranUjian::query()->lockForUpdate()->findOrFail($id);
    }

    public function buat(array $data): PendaftaranUjian
    {
        return PendaftaranUjian::create($data);
    }

    public function perbarui(PendaftaranUjian $pendaftaran, array $data): PendaftaranUjian
    {
        $pendaftaran->update($data);

        return $pendaftaran->fresh($this->relasi());
    }

    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return PendaftaranUjian::query()
            ->select([
                'id',
                'slot_ujian_id',
                'pengguna_id',
                'status',
                'lokasi_bukti_pembayaran',
                'nama_asli_bukti_pembayaran',
                'tipe_mime_bukti_pembayaran',
                'ukuran_bukti_pembayaran',
                'catatan_admin',
                'diproses_oleh_id',
                'diproses_pada',
                'created_at',
                'updated_at',
            ])
            ->with([
                'pengguna:id,name,email',
                'pengguna.profilPeserta:id,pengguna_id,jenis_peserta,nomor_identitas',
                'slotUjian:id,periode_ujian_id,tanggal,waktu_mulai,waktu_selesai',
                'slotUjian.periodeUjian:id,ujian_id,judul',
                'slotUjian.periodeUjian.ujian:id,judul,mode,program_tes_id',
                'slotUjian.periodeUjian.ujian.programTes:id,nama',
                'diprosesOleh:id,name',
            ])
            ->whereHas(
                'slotUjian.periodeUjian.ujian',
                fn (Builder $query) => $query->where('mode', ModeUjian::OFFICIAL),
            )
            ->when($filters['program_tes_id'] ?? null, fn ($query, $programTesId) => $query->whereHas(
                'slotUjian.periodeUjian.ujian',
                fn ($ujianQuery) => $ujianQuery->where('program_tes_id', $programTesId),
            ))
            ->when($filters['ujian_id'] ?? null, fn ($query, $ujianId) => $query->whereHas(
                'slotUjian.periodeUjian',
                fn ($periodeQuery) => $periodeQuery->where('ujian_id', $ujianId),
            ))
            ->when($filters['periode_ujian_id'] ?? null, fn ($query, $periodeUjianId) => $query->whereHas(
                'slotUjian',
                fn ($slotQuery) => $slotQuery->where('periode_ujian_id', $periodeUjianId),
            ))
            ->when($filters['slot_ujian_id'] ?? null, fn ($query, $slotUjianId) => $query->where('slot_ujian_id', $slotUjianId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function ($query, $search): void {
                $query->whereHas('pengguna', function ($penggunaQuery) use ($search): void {
                    $penggunaQuery->where(function ($query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhereHas('profilPeserta', fn ($profileQuery) => $profileQuery
                                ->where('nomor_identitas', 'like', "%{$search}%"));
                    });
                });
            })
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginateNilaiOffline(array $filters, int $perPage = 15): \Illuminate\Pagination\LengthAwarePaginator
    {
        return PendaftaranUjian::query()
            ->with([
                'pengguna.profilPeserta.fakultas',
                'pengguna.profilPeserta.programStudi',
                'slotUjian.periodeUjian.ujian.programTes',
            ])
            ->where('status', StatusPendaftaranUjian::APPROVED)
            ->whereHas('slotUjian.periodeUjian.ujian', function (Builder $query): void {
                $query->where('mode', ModeUjian::OFFICIAL)
                    ->where('pelaksanaan', PelaksanaanUjian::OFFLINE);
            })
            ->when($filters['program_tes_id'] ?? $filters['f_program_tes_id'] ?? null, fn (Builder $query, string $programTesId) => $query->whereHas(
                'slotUjian.periodeUjian.ujian',
                fn (Builder $ujianQuery) => $ujianQuery->where('program_tes_id', $programTesId),
            ))
            ->when($filters['f_ujian_id'] ?? null, fn (Builder $query, string $ujianId) => $query->whereHas(
                'slotUjian.periodeUjian',
                fn (Builder $periodeQuery) => $periodeQuery->where('ujian_id', $ujianId),
            ))
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->whereHas('pengguna', function (Builder $penggunaQuery) use ($search): void {
                    $penggunaQuery->where(function (Builder $query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhereHas('profilPeserta', fn (Builder $profileQuery) => $profileQuery
                                ->where('nomor_identitas', 'like', "%{$search}%"));
                    });
                });
            })
            ->when($filters['status_nilai'] ?? null, function (Builder $query, string $status): void {
                if ($status === 'belum') {
                    $query->whereNotExists(function (\Illuminate\Database\Query\Builder $subquery): void {
                        $subquery->selectRaw('1')
                            ->from('sesi_ujian')
                            ->whereColumn('sesi_ujian.slot_ujian_id', 'pendaftaran_ujian.slot_ujian_id')
                            ->whereColumn('sesi_ujian.pengguna_id', 'pendaftaran_ujian.pengguna_id');
                    });

                    return;
                }

                if ($status === 'sudah') {
                    $query->whereExists(function (\Illuminate\Database\Query\Builder $subquery): void {
                        $subquery->selectRaw('1')
                            ->from('sesi_ujian')
                            ->whereColumn('sesi_ujian.slot_ujian_id', 'pendaftaran_ujian.slot_ujian_id')
                            ->whereColumn('sesi_ujian.pengguna_id', 'pendaftaran_ujian.pengguna_id');
                    });
                }
            })
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function jumlahPesertaOfflinePerProgramTes(): SupportCollection
    {
        return PendaftaranUjian::query()
            ->join('slot_ujian', 'slot_ujian.id', '=', 'pendaftaran_ujian.slot_ujian_id')
            ->join('periode_ujian', 'periode_ujian.id', '=', 'slot_ujian.periode_ujian_id')
            ->join('ujian', 'ujian.id', '=', 'periode_ujian.ujian_id')
            ->where('pendaftaran_ujian.status', StatusPendaftaranUjian::APPROVED)
            ->where('ujian.mode', ModeUjian::OFFICIAL)
            ->where('ujian.pelaksanaan', PelaksanaanUjian::OFFLINE)
            ->selectRaw('ujian.program_tes_id, COUNT(DISTINCT pendaftaran_ujian.pengguna_id) as jumlah')
            ->groupBy('ujian.program_tes_id')
            ->pluck('jumlah', 'ujian.program_tes_id');
    }

    public function ringkasanStatusPerUjian(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $status = $filters['status'] ?? null;
        $statusValue = $status instanceof StatusPendaftaranUjian ? $status->value : $status;

        return PendaftaranUjian::query()
            ->join('slot_ujian', 'slot_ujian.id', '=', 'pendaftaran_ujian.slot_ujian_id')
            ->join('periode_ujian', 'periode_ujian.id', '=', 'slot_ujian.periode_ujian_id')
            ->join('ujian', 'ujian.id', '=', 'periode_ujian.ujian_id')
            ->join('program_tes', 'program_tes.id', '=', 'ujian.program_tes_id')
            ->select([
                'ujian.id as id',
                'ujian.judul as judul',
                'ujian.mode as mode',
                'ujian.program_tes_id as program_tes_id',
                'program_tes.nama as program_tes_nama',
            ])
            ->selectRaw('COUNT(pendaftaran_ujian.id) as jumlah_pendaftaran')
            ->selectRaw('COUNT(CASE WHEN pendaftaran_ujian.status = ? THEN 1 END) as pending_count', [StatusPendaftaranUjian::PENDING->value])
            ->selectRaw('COUNT(CASE WHEN pendaftaran_ujian.status = ? THEN 1 END) as approved_count', [StatusPendaftaranUjian::APPROVED->value])
            ->selectRaw('COUNT(CASE WHEN pendaftaran_ujian.status = ? THEN 1 END) as rejected_count', [StatusPendaftaranUjian::REJECTED->value])
            ->selectRaw('COUNT(CASE WHEN pendaftaran_ujian.status = ? THEN 1 END) as cancelled_count', [StatusPendaftaranUjian::CANCELLED->value])
            ->selectRaw('COUNT(CASE WHEN pendaftaran_ujian.status = ? THEN 1 END) as expired_count', [StatusPendaftaranUjian::EXPIRED->value])
            ->where('ujian.mode', ModeUjian::OFFICIAL)
            ->when($filters['program_tes_id'] ?? null, fn ($query, $programTesId) => $query->where(
                'ujian.program_tes_id',
                $programTesId,
            ))
            ->when(filled($filters['search'] ?? null), function ($query) use ($filters): void {
                $search = (string) ($filters['search'] ?? '');

                $query->where(function ($query) use ($search): void {
                    $query->where('ujian.judul', 'like', "%{$search}%")
                        ->orWhere('program_tes.nama', 'like', "%{$search}%");
                });
            })
            ->when(filled($statusValue), fn ($query) => $query->havingRaw(
                'COUNT(CASE WHEN pendaftaran_ujian.status = ? THEN 1 END) > 0',
                [$statusValue],
            ))
            ->groupBy([
                'ujian.id',
                'ujian.judul',
                'ujian.mode',
                'ujian.program_tes_id',
                'program_tes.nama',
            ])
            ->orderBy('program_tes.nama')
            ->orderBy('ujian.judul')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (PendaftaranUjian $row): array => [
                'id' => (string) $row->getAttribute('id'),
                'judul' => (string) $row->getAttribute('judul'),
                'mode' => (string) $row->getAttribute('mode'),
                'programTesNama' => (string) $row->getAttribute('program_tes_nama'),
                'jumlahPendaftaran' => (int) $row->getAttribute('jumlah_pendaftaran'),
                'pendingCount' => (int) $row->getAttribute('pending_count'),
                'approvedCount' => (int) $row->getAttribute('approved_count'),
                'rejectedCount' => (int) $row->getAttribute('rejected_count'),
                'cancelledCount' => (int) $row->getAttribute('cancelled_count'),
                'expiredCount' => (int) $row->getAttribute('expired_count'),
            ]);
    }

    /**
     * @return Collection<int, PendaftaranUjian>
     */
    public function pendingUntukUjian(string $ujianId): Collection
    {
        return PendaftaranUjian::query()
            ->with('pengguna:id,name')
            ->where('status', StatusPendaftaranUjian::PENDING)
            ->whereHas(
                'slotUjian.periodeUjian.ujian',
                fn (Builder $query) => $query
                    ->where('id', $ujianId)
                    ->where('mode', ModeUjian::OFFICIAL),
            )
            ->orderBy('id')
            ->get();
    }

    public function hitungPending(): int
    {
        return PendaftaranUjian::query()
            ->where('status', StatusPendaftaranUjian::PENDING)
            ->whereHas(
                'slotUjian.periodeUjian.ujian',
                fn (Builder $query) => $query->where('mode', ModeUjian::OFFICIAL),
            )
            ->count();
    }

    public function hitungPerBulan(int $bulan = 6): array
    {
        $mulai = now()->startOfMonth()->subMonths(max(1, $bulan) - 1);
        $hasil = [];

        foreach (PendaftaranUjian::query()
            ->where('created_at', '>=', $mulai)
            ->get(['created_at'])
            ->groupBy(fn (PendaftaranUjian $pendaftaran): string => $pendaftaran->created_at->format('Y-m')) as $key => $items) {
            $hasil[(string) $key] = (int) $items->count();
        }

        return $hasil;
    }

    /**
     * @return SupportCollection<int, array{id: string, kode: string, nama: string, jumlahUjian: int}>
     */
    public function ringkasanPesertaPerProgramTes(): SupportCollection
    {
        return PendaftaranUjian::query()
            ->join('slot_ujian', 'slot_ujian.id', '=', 'pendaftaran_ujian.slot_ujian_id')
            ->join('periode_ujian', 'periode_ujian.id', '=', 'slot_ujian.periode_ujian_id')
            ->join('ujian', 'ujian.id', '=', 'periode_ujian.ujian_id')
            ->join('program_tes', 'program_tes.id', '=', 'ujian.program_tes_id')
            ->where('ujian.mode', ModeUjian::OFFICIAL)
            ->select([
                'program_tes.id as id',
                'program_tes.kode as kode',
                'program_tes.nama as nama',
            ])
            ->selectRaw('COUNT(DISTINCT ujian.id) as jumlah_ujian')
            ->groupBy([
                'program_tes.id',
                'program_tes.kode',
                'program_tes.nama',
            ])
            ->orderBy('program_tes.nama')
            ->get()
            ->map(fn (PendaftaranUjian $row): array => [
                'id' => (string) $row->getAttribute('id'),
                'kode' => (string) $row->getAttribute('kode'),
                'nama' => (string) $row->getAttribute('nama'),
                'jumlahUjian' => (int) $row->getAttribute('jumlah_ujian'),
            ]);
    }

    public function hitungDisetujui(string $slotUjianId): int
    {
        return PendaftaranUjian::query()
            ->where('slot_ujian_id', $slotUjianId)
            ->where('status', StatusPendaftaranUjian::APPROVED)
            ->count();
    }

    public function hitungPendaftaranAktif(string $slotUjianId, ?string $kecualiId = null): int
    {
        return PendaftaranUjian::query()
            ->where('slot_ujian_id', $slotUjianId)
            ->whereIn('status', [
                StatusPendaftaranUjian::PENDING,
                StatusPendaftaranUjian::APPROVED,
            ])
            ->when($kecualiId, fn (Builder $query) => $query->where('id', '!=', $kecualiId))
            ->count();
    }

    public function memilikiAktifUntukUjian(string $penggunaId, string $ujianId, ?string $kecualiId = null): bool
    {
        return PendaftaranUjian::query()
            ->where('pengguna_id', $penggunaId)
            ->when($kecualiId, fn (Builder $query) => $query->where('id', '!=', $kecualiId))
            ->whereHas(
                'slotUjian.periodeUjian',
                fn (Builder $query) => $query->where('ujian_id', $ujianId),
            )
            ->where(function (Builder $query): void {
                $query->where('status', StatusPendaftaranUjian::PENDING)
                    ->orWhere(function (Builder $query): void {
                        $query->where('status', StatusPendaftaranUjian::APPROVED)
                            ->whereNotExists(function ($subQuery): void {
                                $subQuery->selectRaw('1')
                                    ->from('sesi_ujian')
                                    ->whereColumn('sesi_ujian.slot_ujian_id', 'pendaftaran_ujian.slot_ujian_id')
                                    ->whereColumn('sesi_ujian.pengguna_id', 'pendaftaran_ujian.pengguna_id')
                                    ->whereIn('sesi_ujian.status', [
                                        StatusSesi::SUBMITTED->value,
                                        StatusSesi::TERMINATED->value,
                                    ]);
                            })
                            ->where(function (Builder $query): void {
                                $query->whereHas(
                                    'slotUjian.periodeUjian.ujian',
                                    fn (Builder $ujianQuery) => $ujianQuery
                                        ->where('pelaksanaan', PelaksanaanUjian::ONLINE),
                                )->orWhereHas('slotUjian', function (Builder $slotQuery): void {
                                    $slotQuery->whereDate('tanggal', '>', now()->toDateString())
                                        ->orWhere(function (Builder $slotQuery): void {
                                            $slotQuery->whereDate('tanggal', now()->toDateString())
                                                ->whereTime('waktu_selesai', '>', now()->format('H:i:s'));
                                        });
                                });
                            });
                    });
            })
            ->exists();
    }

    public function memilikiNoShowUntukUjian(string $penggunaId, string $ujianId): bool
    {
        return PendaftaranUjian::query()
            ->where('pengguna_id', $penggunaId)
            ->where('status', StatusPendaftaranUjian::EXPIRED)
            ->whereHas(
                'slotUjian.periodeUjian',
                fn (Builder $query) => $query->where('ujian_id', $ujianId),
            )
            ->exists();
    }

    public function temukanBentrokJadwal(
        string $penggunaId,
        SlotUjian $slotUjian,
        ?string $kecualiId = null,
    ): ?PendaftaranUjian {
        return PendaftaranUjian::query()
            ->with(['slotUjian.periodeUjian.ujian'])
            ->where('pengguna_id', $penggunaId)
            ->whereIn('status', [
                StatusPendaftaranUjian::PENDING,
                StatusPendaftaranUjian::APPROVED,
            ])
            ->when($kecualiId, fn (Builder $query) => $query->where('id', '!=', $kecualiId))
            ->whereHas('slotUjian', function (Builder $query) use ($slotUjian): void {
                $query->whereDate('tanggal', $slotUjian->tanggal->toDateString())
                    ->whereTime('waktu_mulai', '<', substr((string) $slotUjian->waktu_selesai, 0, 8))
                    ->whereTime('waktu_selesai', '>', substr((string) $slotUjian->waktu_mulai, 0, 8));
            })
            ->first();
    }

    public function kandidatNoShow(int $batas = 200): Collection
    {
        return PendaftaranUjian::query()
            ->select('pendaftaran_ujian.*')
            ->join('slot_ujian', 'slot_ujian.id', '=', 'pendaftaran_ujian.slot_ujian_id')
            ->with(['slotUjian.periodeUjian.ujian', 'pengguna'])
            ->where('pendaftaran_ujian.status', StatusPendaftaranUjian::APPROVED)
            ->whereHas(
                'slotUjian.periodeUjian.ujian',
                fn (Builder $query) => $query->where('pelaksanaan', PelaksanaanUjian::ONLINE),
            )
            ->where(function (Builder $query): void {
                $query->whereDate('slot_ujian.tanggal', '<', now()->toDateString())
                    ->orWhere(function (Builder $query): void {
                        $query->whereDate('slot_ujian.tanggal', now()->toDateString())
                            ->whereTime('slot_ujian.waktu_mulai', '<=', now()->format('H:i:s'));
                    });
            })
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('sesi_ujian')
                    ->whereColumn('sesi_ujian.slot_ujian_id', 'pendaftaran_ujian.slot_ujian_id')
                    ->whereColumn('sesi_ujian.pengguna_id', 'pendaftaran_ujian.pengguna_id');
            })
            ->orderBy('slot_ujian.tanggal')
            ->orderBy('slot_ujian.waktu_mulai')
            ->limit($batas)
            ->get();
    }

    public function kandidatPendingLewatSlot(int $batas = 200): Collection
    {
        return PendaftaranUjian::query()
            ->select('pendaftaran_ujian.*')
            ->join('slot_ujian', 'slot_ujian.id', '=', 'pendaftaran_ujian.slot_ujian_id')
            ->with(['slotUjian.periodeUjian.ujian', 'pengguna'])
            ->where('pendaftaran_ujian.status', StatusPendaftaranUjian::PENDING)
            ->where(function (Builder $query): void {
                $query->whereDate('slot_ujian.tanggal', '<', now()->toDateString())
                    ->orWhere(function (Builder $query): void {
                        $query->whereDate('slot_ujian.tanggal', now()->toDateString())
                            ->whereTime('slot_ujian.waktu_mulai', '<=', now()->format('H:i:s'));
                    });
            })
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('sesi_ujian')
                    ->whereColumn('sesi_ujian.slot_ujian_id', 'pendaftaran_ujian.slot_ujian_id')
                    ->whereColumn('sesi_ujian.pengguna_id', 'pendaftaran_ujian.pengguna_id');
            })
            ->orderBy('slot_ujian.tanggal')
            ->orderBy('slot_ujian.waktu_mulai')
            ->limit($batas)
            ->get();
    }

    public function memilikiUntukPeriodeUjian(string $periodeUjianId): bool
    {
        return PendaftaranUjian::query()
            ->whereHas('slotUjian', fn ($query) => $query->where('periode_ujian_id', $periodeUjianId))
            ->exists();
    }

    public function ringkasanStatusPerSlot(array $slotUjianIds): array
    {
        if ($slotUjianIds === []) {
            return [];
        }

        return PendaftaranUjian::query()
            ->select('slot_ujian_id')
            ->selectRaw('COUNT(*) as jumlah_pendaftaran')
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as pending_count', [StatusPendaftaranUjian::PENDING->value])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as approved_count', [StatusPendaftaranUjian::APPROVED->value])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as rejected_count', [StatusPendaftaranUjian::REJECTED->value])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as cancelled_count', [StatusPendaftaranUjian::CANCELLED->value])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as expired_count', [StatusPendaftaranUjian::EXPIRED->value])
            ->whereIn('slot_ujian_id', $slotUjianIds)
            ->groupBy('slot_ujian_id')
            ->get()
            ->mapWithKeys(fn ($row): array => [
                $row->getAttribute('slot_ujian_id') => [
                    'jumlahPendaftaran' => (int) $row->getAttribute('jumlah_pendaftaran'),
                    'pendingCount' => (int) $row->getAttribute('pending_count'),
                    'approvedCount' => (int) $row->getAttribute('approved_count'),
                    'rejectedCount' => (int) $row->getAttribute('rejected_count'),
                    'cancelledCount' => (int) $row->getAttribute('cancelled_count'),
                    'expiredCount' => (int) $row->getAttribute('expired_count'),
                ],
            ])
            ->all();
    }

    public function memilikiAktifDalamPeriode(string $penggunaId, string $periodeUjianId, ?string $kecualiId = null): bool
    {
        // Status APPROVED tetap dihitung meski sesinya sudah selesai; aturannya
        // hanya boleh satu pendaftaran per periode.
        return PendaftaranUjian::query()
            ->where('pengguna_id', $penggunaId)
            ->whereIn('status', [
                StatusPendaftaranUjian::PENDING,
                StatusPendaftaranUjian::APPROVED,
            ])
            ->when($kecualiId, fn ($query) => $query->where('id', '!=', $kecualiId))
            ->whereHas('slotUjian', fn ($query) => $query->where('periode_ujian_id', $periodeUjianId))
            ->exists();
    }

    public function statusUntukSlot(string $penggunaId, array $slotUjianIds): array
    {
        if ($slotUjianIds === []) {
            return [];
        }

        return PendaftaranUjian::query()
            ->where('pengguna_id', $penggunaId)
            ->whereIn('slot_ujian_id', $slotUjianIds)
            ->get(['id', 'slot_ujian_id', 'status'])
            ->mapWithKeys(fn (PendaftaranUjian $pendaftaran): array => [
                $pendaftaran->slot_ujian_id => [
                    'id' => $pendaftaran->id,
                    'status' => $pendaftaran->status->value,
                ],
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function relasi(): array
    {
        return [
            'pengguna.profilPeserta.fakultas',
            'pengguna.profilPeserta.programStudi',
            'slotUjian.periodeUjian.ujian.programTes',
            'diprosesOleh',
        ];
    }

    /**
     * @return Builder<PendaftaranUjian>
     */
    private function queryDenganRelasi(): Builder
    {
        return PendaftaranUjian::query()->with($this->relasi());
    }
}
