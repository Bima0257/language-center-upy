<?php

namespace App\Modules\PelaksanaanUjian\Repositories;

use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Models\SesiUjian;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SesiUjianRepository implements SesiUjianRepositoryInterface
{
    public function findOrFail(string $id): SesiUjian
    {
        return SesiUjian::with([
            'catatanPelanggaran',
            'ujian.programTes',
            'ujian.partUjian.section',
            'slotUjian.periodeUjian.ujian',
            'slotUjian',
            'partUjianAktif.section',
            'skemaPenilaian',
            'hasilPenilaian.section',
        ])->findOrFail($id);
    }

    public function temukanHasilUntukPengguna(string $id, string $penggunaId): ?SesiUjian
    {
        return SesiUjian::with([
            'jawaban',
            'ujian.programTes',
            'ujian.partUjian.section',
            'slotUjian.periodeUjian.ujian.programTes',
            'slotUjian.periodeUjian.ujian.partUjian.section',
            'hasilPenilaian.section',
        ])
            ->where('pengguna_id', $penggunaId)
            ->find($id);
    }

    public function temukanUntukUpdate(string $id): SesiUjian
    {
        return SesiUjian::with([
            'ujian.programTes',
            'ujian.partUjian.section',
            'slotUjian.periodeUjian.ujian',
            'slotUjian',
            'partUjianAktif.section',
        ])->lockForUpdate()->findOrFail($id);
    }

    public function temukanDenganJawaban(string $id): ?SesiUjian
    {
        return SesiUjian::with([
            'jawaban',
            'ujian.programTes',
            'ujian.partUjian',
            'slotUjian.periodeUjian.ujian.partUjian',
        ])->find($id);
    }

    public function temukanDenganJawabanUntukUpdate(string $id): ?SesiUjian
    {
        return SesiUjian::with([
            'jawaban',
            'ujian.programTes',
            'ujian.partUjian',
            'slotUjian.periodeUjian.ujian.partUjian',
        ])->lockForUpdate()->find($id);
    }

    public function create(array $data): SesiUjian
    {
        return SesiUjian::create($data);
    }

    public function update(string $id, array $data): SesiUjian
    {
        $sesi = SesiUjian::findOrFail($id);
        $sesi->update($data);

        return $sesi->fresh();
    }

    public function memilikiSesiAktif(string $penggunaId): bool
    {
        return SesiUjian::where('pengguna_id', $penggunaId)
            ->whereIn('status', [StatusSesi::PENDING, StatusSesi::IN_PROGRESS])
            ->exists();
    }

    public function temukanSesiAktif(string $penggunaId): ?SesiUjian
    {
        return SesiUjian::where('pengguna_id', $penggunaId)
            ->whereIn('status', [StatusSesi::PENDING, StatusSesi::IN_PROGRESS])
            ->latest('updated_at')
            ->first();
    }

    public function memilikiSesiUntukPeriode(string $penggunaId, string $periodeUjianId): bool
    {
        return SesiUjian::where('pengguna_id', $penggunaId)
            ->whereHas('slotUjian', fn ($q) => $q->where('periode_ujian_id', $periodeUjianId))
            ->exists();
    }

    public function ambilSesiAktifDenganPeriode(string $periodeUjianId): Collection
    {
        return SesiUjian::with('pengguna.profilPeserta')
            ->whereHas('slotUjian', fn ($q) => $q->where('periode_ujian_id', $periodeUjianId))
            ->where('status', StatusSesi::IN_PROGRESS)
            ->get();
    }

    public function ambilSesiDitandai(bool $sertakanDitinjau = false): Collection
    {
        $query = $this->querySesiDitandai();

        if (! $sertakanDitinjau) {
            $query->whereNull('ditinjau_pada');
        }

        return $query->orderByDesc('created_at')->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateSesiDitandai(bool $sertakanDitinjau = false, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->querySesiDitandai();

        if (! $sertakanDitinjau) {
            $query->whereNull('ditinjau_pada');
        }

        return $this->terapkanFilterMonitoring($query, $filters)
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function ambilSesiAktif(): Collection
    {
        return $this->querySesiAktif()
            ->orderByDesc('dimulai_pada')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateSesiAktif(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->terapkanFilterMonitoring($this->querySesiAktif(), $filters)
            ->orderByDesc('dimulai_pada')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function terapkanFilterMonitoring(Builder $query, array $filters): Builder
    {
        $pencarian = trim((string) ($filters['q'] ?? $filters['search'] ?? ''));

        if ($pencarian === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($pencarian): void {
            $query->whereHas('pengguna', function (Builder $penggunaQuery) use ($pencarian): void {
                $penggunaQuery->where('name', 'like', "%{$pencarian}%")
                    ->orWhere('email', 'like', "%{$pencarian}%");
            })
                ->orWhereHas('ujian', fn (Builder $ujianQuery) => $ujianQuery
                    ->where('judul', 'like', "%{$pencarian}%"))
                ->orWhereHas('slotUjian.periodeUjian.ujian', fn (Builder $ujianQuery) => $ujianQuery
                    ->where('judul', 'like', "%{$pencarian}%"));
        });
    }

    private function querySesiDitandai(): Builder
    {
        return SesiUjian::query()
            ->select([
                'id',
                'slot_ujian_id',
                'ujian_id',
                'pengguna_id',
                'status',
                'dimulai_pada',
                'diserahkan_pada',
                'dihentikan_pada',
                'jumlah_pelanggaran',
                'batas_pelanggaran',
                'ditandai',
                'alasan_penandaan',
                'status_tinjauan',
                'ditinjau_pada',
                'created_at',
            ])
            ->with([
                'pengguna:id,name,email',
                'pengguna.profilPeserta:id,pengguna_id,jenis_peserta,nomor_identitas',
                'ujian:id,judul,durasi_menit,program_tes_id',
                'ujian.programTes:id,nama,batas_pelanggaran',
                'slotUjian:id,periode_ujian_id,tanggal,waktu_mulai,waktu_selesai',
                'slotUjian.periodeUjian:id,ujian_id',
                'slotUjian.periodeUjian.ujian:id,judul,durasi_menit,program_tes_id',
                'slotUjian.periodeUjian.ujian.programTes:id,nama,batas_pelanggaran',
            ])
            ->whereNotNull('slot_ujian_id')
            ->where('ditandai', true);
    }

    private function querySesiAktif(): Builder
    {
        return SesiUjian::query()
            ->select([
                'id',
                'slot_ujian_id',
                'ujian_id',
                'pengguna_id',
                'status',
                'dimulai_pada',
                'diserahkan_pada',
                'dihentikan_pada',
                'jumlah_pelanggaran',
                'batas_pelanggaran',
                'ditandai',
                'alasan_penandaan',
                'created_at',
            ])
            ->with([
                'pengguna:id,name,email',
                'pengguna.profilPeserta:id,pengguna_id,jenis_peserta,nomor_identitas',
                'ujian:id,judul,durasi_menit,program_tes_id',
                'ujian.programTes:id,nama,batas_pelanggaran',
                'slotUjian:id,periode_ujian_id,tanggal,waktu_mulai,waktu_selesai',
                'slotUjian.periodeUjian:id,ujian_id',
                'slotUjian.periodeUjian.ujian:id,judul,durasi_menit,program_tes_id',
                'slotUjian.periodeUjian.ujian.programTes:id,nama,batas_pelanggaran',
            ])
            ->withCount('jawaban')
            ->whereNotNull('slot_ujian_id')
            ->where('status', StatusSesi::IN_PROGRESS);
    }

    public function ambilSesiBerjalan(): Collection
    {
        return SesiUjian::with([
            'ujian',
            'slotUjian.periodeUjian.ujian',
        ])
            ->where('status', StatusSesi::IN_PROGRESS)
            ->whereNotNull('dimulai_pada')
            ->get();
    }

    public function terbaruUntukPengguna(string $penggunaId, int $batas = 3): Collection
    {
        return SesiUjian::query()
            ->select([
                'id',
                'ujian_id',
                'slot_ujian_id',
                'status',
                'status_tinjauan',
                'lulus',
                'skor_total',
                'skor_total_maksimum',
                'created_at',
            ])
            ->with([
                'ujian:id,judul',
                'slotUjian:id,periode_ujian_id',
                'slotUjian.periodeUjian:id,ujian_id',
                'slotUjian.periodeUjian.ujian:id,judul',
            ])
            ->where('pengguna_id', $penggunaId)
            ->orderBy('created_at', 'desc')
            ->take($batas)
            ->get();
    }

    public function sesiLayakSertifikat(int $batas = 100): Collection
    {
        $batas = max(1, min($batas, 200));

        return SesiUjian::query()
            ->with([
                'pengguna.profilPeserta',
                'ujian.programTes',
                'slotUjian.periodeUjian.ujian.programTes',
            ])
            ->where('status', StatusSesi::SUBMITTED)
            ->where('lulus', true)
            ->where(function (Builder $query): void {
                $query->whereHas('ujian', fn (Builder $ujian) => $ujian->where('mode', ModeUjian::OFFICIAL))
                    ->orWhereHas(
                        'slotUjian.periodeUjian.ujian',
                        fn (Builder $ujian) => $ujian->where('mode', ModeUjian::OFFICIAL),
                    );
            })
            ->where(function (Builder $query): void {
                $query->whereNull('status_tinjauan')
                    ->orWhere('status_tinjauan', 'sah');
            })
            ->where(function (Builder $query): void {
                $query->where('ditandai', false)
                    ->orWhere('status_tinjauan', 'sah');
            })
            ->whereDoesntHave('sertifikat')
            ->orderByDesc('diserahkan_pada')
            ->limit($batas)
            ->get();
    }

    public function sesiUjianUlangUntukPendaftaran(string $penggunaId, string $programTesId): ?SesiUjian
    {
        return SesiUjian::query()
            ->where('pengguna_id', $penggunaId)
            ->whereNotNull('slot_ujian_id')
            ->where('status_tinjauan', 'tidak_sah')
            ->where('ditandai', true)
            ->whereNotNull('ditinjau_pada')
            ->where(function (Builder $query) use ($programTesId): void {
                $query->whereHas('ujian', fn (Builder $ujianQuery) => $ujianQuery
                    ->where('program_tes_id', $programTesId))
                    ->orWhereHas('slotUjian.periodeUjian.ujian', fn (Builder $ujianQuery) => $ujianQuery
                        ->where('program_tes_id', $programTesId));
            })
            ->whereDoesntHave('pendaftaranRetake', fn (Builder $pendaftaranQuery) => $pendaftaranQuery
                ->whereIn('status', [
                    StatusPendaftaranUjian::PENDING,
                    StatusPendaftaranUjian::APPROVED,
                ]))
            ->orderByDesc('ditinjau_pada')
            ->first();
    }

    public function sesiUntukSlotDanPengguna(string $slotUjianId, string $penggunaId): ?SesiUjian
    {
        return SesiUjian::query()
            ->where('slot_ujian_id', $slotUjianId)
            ->where('pengguna_id', $penggunaId)
            ->first();
    }

    public function sesiUntukSlotDanPenggunaUntukUpdate(string $slotUjianId, string $penggunaId): ?SesiUjian
    {
        return SesiUjian::query()
            ->with('sertifikat')
            ->where('slot_ujian_id', $slotUjianId)
            ->where('pengguna_id', $penggunaId)
            ->lockForUpdate()
            ->first();
    }

    public function sesiTerakhirPerSlot(string $penggunaId, array $slotUjianIds): array
    {
        if ($slotUjianIds === []) {
            return [];
        }

        return SesiUjian::query()
            ->where('pengguna_id', $penggunaId)
            ->whereIn('slot_ujian_id', $slotUjianIds)
            ->latest('created_at')
            ->get(['id', 'slot_ujian_id', 'status'])
            ->unique('slot_ujian_id')
            ->mapWithKeys(fn (SesiUjian $sesi): array => [
                $sesi->slot_ujian_id => [
                    'id' => $sesi->id,
                    'status' => $sesi->status->value,
                    'slot_ujian_id' => $sesi->slot_ujian_id,
                ],
            ])
            ->all();
    }

    public function sesiTerakhirPerPeriode(string $penggunaId, array $periodeUjianIds): array
    {
        if ($periodeUjianIds === []) {
            return [];
        }

        return SesiUjian::query()
            ->where('pengguna_id', $penggunaId)
            ->whereHas('slotUjian', fn ($query) => $query->whereIn('periode_ujian_id', $periodeUjianIds))
            ->with('slotUjian:id,periode_ujian_id')
            ->latest('created_at')
            ->get()
            ->unique(fn (SesiUjian $sesi): ?string => $sesi->slotUjian?->periode_ujian_id)
            ->mapWithKeys(function (SesiUjian $sesi): array {
                $periodeUjianId = $sesi->slotUjian?->periode_ujian_id;

                if ($periodeUjianId === null) {
                    return [];
                }

                return [
                    $periodeUjianId => [
                        'id' => $sesi->id,
                        'status' => $sesi->status->value,
                        'slot_ujian_id' => $sesi->slot_ujian_id,
                    ],
                ];
            })
            ->all();
    }

    public function temukanDenganSwafoto(string $path): ?SesiUjian
    {
        return SesiUjian::query()
            ->where('lokasi_swafoto', $path)
            ->first();
    }

    public function sesiSudahDimulaiUntukSlot(string $slotUjianId, string $penggunaId, ?string $kecualiSesiId = null): bool
    {
        return SesiUjian::query()
            ->where('slot_ujian_id', $slotUjianId)
            ->where('pengguna_id', $penggunaId)
            ->when($kecualiSesiId, fn (Builder $query) => $query->where('id', '!=', $kecualiSesiId))
            ->whereNotNull('dimulai_pada')
            ->exists();
    }

    public function nilaiUntukSlotDanPengguna(array $slotUjianIds, array $penggunaIds): Collection
    {
        if ($slotUjianIds === [] || $penggunaIds === []) {
            return new Collection;
        }

        return SesiUjian::query()
            ->with(['hasilPenilaian', 'sertifikat'])
            ->whereIn('slot_ujian_id', $slotUjianIds)
            ->whereIn('pengguna_id', $penggunaIds)
            ->get();
    }

    public function ringkasanHasilUntukPengguna(string $penggunaId): array
    {
        $ringkasan = SesiUjian::query()
            ->where('pengguna_id', $penggunaId)
            ->where('status', StatusSesi::SUBMITTED)
            ->where(fn (Builder $query) => $query
                ->whereNull('status_tinjauan')
                ->orWhere('status_tinjauan', 'sah'))
            ->selectRaw('COUNT(CASE WHEN slot_ujian_id IS NULL AND ujian_id IS NOT NULL THEN 1 END) as tryout_selesai')
            ->selectRaw('COUNT(CASE WHEN slot_ujian_id IS NOT NULL THEN 1 END) as ujian_resmi_selesai')
            ->selectRaw('AVG(skor_total) as rata_rata_skor')
            ->first();

        $rataRataSkor = $ringkasan?->getAttribute('rata_rata_skor');

        return [
            'tryoutSelesai' => (int) ($ringkasan?->getAttribute('tryout_selesai') ?? 0),
            'ujianResmiSelesai' => (int) ($ringkasan?->getAttribute('ujian_resmi_selesai') ?? 0),
            'rataRataSkor' => $rataRataSkor !== null ? round((float) $rataRataSkor, 1) : null,
        ];
    }

    public function paginateRiwayatUntukPengguna(
        string $penggunaId,
        ModeUjian $mode,
        ?string $pencarian,
        int $perHalaman = 10,
    ): LengthAwarePaginator {
        return SesiUjian::query()
            ->with([
                'ujian.programTes',
                'slotUjian.periodeUjian.ujian.programTes',
            ])
            ->where('pengguna_id', $penggunaId)
            ->whereIn('status', [StatusSesi::SUBMITTED, StatusSesi::TERMINATED])
            ->when(
                $mode === ModeUjian::OFFICIAL,
                fn (Builder $query) => $query->whereNotNull('slot_ujian_id'),
            )
            ->when(
                $mode === ModeUjian::TRYOUT,
                fn (Builder $query) => $query
                    ->whereNull('slot_ujian_id')
                    ->whereNotNull('ujian_id'),
            )
            ->when(filled($pencarian), function (Builder $query) use ($pencarian): void {
                $query->where(function (Builder $query) use ($pencarian): void {
                    $query->whereHas('ujian', fn (Builder $ujianQuery) => $ujianQuery
                        ->where('judul', 'like', "%{$pencarian}%")
                        ->orWhereHas('programTes', fn (Builder $programQuery) => $programQuery
                            ->where('nama', 'like', "%{$pencarian}%")))
                        ->orWhereHas('slotUjian.periodeUjian.ujian', fn (Builder $ujianQuery) => $ujianQuery
                            ->where('judul', 'like', "%{$pencarian}%")
                            ->orWhereHas('programTes', fn (Builder $programQuery) => $programQuery
                                ->where('nama', 'like', "%{$pencarian}%")));
                });
            })
            ->orderByRaw('COALESCE(diserahkan_pada, dihentikan_pada, created_at) DESC')
            ->orderByDesc('id')
            ->paginate($perHalaman)
            ->withQueryString();
    }

    public function riwayatUntukPeserta(string $penggunaId): Collection
    {
        return SesiUjian::with([
            'ujian.programTes',
            'slotUjian.periodeUjian.ujian.programTes',
        ])
            ->where('pengguna_id', $penggunaId)
            ->whereIn('status', [StatusSesi::SUBMITTED, StatusSesi::TERMINATED])
            ->orderByDesc('created_at')
            ->get();
    }

    public function hitungAktif(): int
    {
        return SesiUjian::query()
            ->whereNotNull('slot_ujian_id')
            ->where('status', StatusSesi::IN_PROGRESS)
            ->count();
    }

    public function hitungDitandaiMenungguTinjauan(): int
    {
        return SesiUjian::query()
            ->whereNotNull('slot_ujian_id')
            ->where('ditandai', true)
            ->whereNull('ditinjau_pada')
            ->count();
    }

    public function sesiDitandaiTerbaru(int $batas = 5): Collection
    {
        return SesiUjian::query()
            ->select([
                'id',
                'pengguna_id',
                'ujian_id',
                'slot_ujian_id',
                'jumlah_pelanggaran',
                'created_at',
            ])
            ->with([
                'pengguna:id,name',
                'ujian:id,judul',
                'slotUjian:id,periode_ujian_id',
                'slotUjian.periodeUjian:id,ujian_id',
                'slotUjian.periodeUjian.ujian:id,judul',
            ])
            ->whereNotNull('slot_ujian_id')
            ->where('ditandai', true)
            ->whereNull('ditinjau_pada')
            ->orderByDesc('created_at')
            ->limit($batas)
            ->get();
    }

    public function hitungPerBulan(int $bulan = 6): array
    {
        $mulai = now()->startOfMonth()->subMonths(max(1, $bulan) - 1);
        $hasil = [];

        foreach (SesiUjian::query()
            ->where('created_at', '>=', $mulai)
            ->get(['created_at'])
            ->groupBy(fn (SesiUjian $sesi): string => $sesi->created_at->format('Y-m')) as $key => $items) {
            $hasil[(string) $key] = (int) $items->count();
        }

        return $hasil;
    }

    public function ringkasanKelulusanResmi(int $bulan = 6): array
    {
        $query = $this->queryKelulusanResmi($bulan);
        $total = (clone $query)->count();
        $lulus = $total > 0 ? (clone $query)->where('lulus', true)->count() : 0;
        $peserta = (clone $query)->distinct()->count('pengguna_id');

        return [
            'total' => $total,
            'peserta' => $peserta,
            'lulus' => $lulus,
            'tidak_lulus' => $total - $lulus,
            'persentase' => $total > 0 ? (int) round(($lulus / $total) * 100) : null,
        ];
    }

    public function hitungKelulusanPerPeriode(int $bulan = 6): array
    {
        return $this->queryKelulusanResmi($bulan)
            ->join('slot_ujian', 'slot_ujian.id', '=', 'sesi_ujian.slot_ujian_id')
            ->join('periode_ujian', 'periode_ujian.id', '=', 'slot_ujian.periode_ujian_id')
            ->select([
                'periode_ujian.id as periode_id',
                'periode_ujian.judul as periode_judul',
                'periode_ujian.tanggal_mulai as periode_tanggal_mulai',
            ])
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN sesi_ujian.lulus = 1 THEN 1 ELSE 0 END) as jumlah_lulus')
            ->groupBy('periode_ujian.id', 'periode_ujian.judul', 'periode_ujian.tanggal_mulai')
            ->orderBy('periode_ujian.tanggal_mulai')
            ->orderBy('periode_ujian.id')
            ->get()
            ->map(function ($baris): array {
                $tanggalMulai = data_get($baris, 'periode_tanggal_mulai');

                return [
                    'id' => (string) data_get($baris, 'periode_id'),
                    'judul' => (string) data_get($baris, 'periode_judul'),
                    'tanggal_mulai' => $tanggalMulai !== null ? (string) $tanggalMulai : null,
                    'total' => (int) data_get($baris, 'total'),
                    'lulus' => (int) data_get($baris, 'jumlah_lulus'),
                ];
            })
            ->all();
    }

    /**
     * @return Builder<SesiUjian>
     */
    private function queryKelulusanResmi(int $bulan = 6): Builder
    {
        $mulai = now()->startOfMonth()->subMonths(max(1, $bulan) - 1);

        return SesiUjian::query()
            ->whereNotNull('slot_ujian_id')
            ->whereIn('status', [StatusSesi::SUBMITTED, StatusSesi::TERMINATED])
            ->whereNotNull('lulus')
            ->where(function (Builder $query): void {
                $query->whereNull('status_tinjauan')
                    ->orWhere('status_tinjauan', 'sah');
            })
            ->whereRaw('COALESCE(sesi_ujian.diserahkan_pada, sesi_ujian.dihentikan_pada, sesi_ujian.created_at) >= ?', [$mulai]);
    }
}
