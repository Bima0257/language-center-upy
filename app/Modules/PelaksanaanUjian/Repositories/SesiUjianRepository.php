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
        $query = SesiUjian::with([
            'pengguna.profilPeserta',
            'ujian.programTes',
            'slotUjian.periodeUjian.ujian.programTes',
            'slotUjian',
        ])
            ->whereNotNull('slot_ujian_id')
            ->where('ditandai', true);

        if (! $sertakanDitinjau) {
            $query->whereNull('ditinjau_pada');
        }

        return $query->orderByDesc('created_at')->get();
    }

    public function ambilSesiAktif(): Collection
    {
        return SesiUjian::with([
            'pengguna.profilPeserta',
            'ujian.programTes',
            'slotUjian.periodeUjian.ujian.programTes',
            'slotUjian',
        ])
            ->withCount('jawaban')
            ->whereNotNull('slot_ujian_id')
            ->where('status', StatusSesi::IN_PROGRESS)
            ->orderByDesc('dimulai_pada')
            ->get();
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
        return SesiUjian::with('ujian', 'slotUjian.periodeUjian.ujian', 'slotUjian')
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
            ->where('status_tinjauan', 'ujian_ulang')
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
        return SesiUjian::with([
            'pengguna',
            'ujian',
            'slotUjian.periodeUjian.ujian',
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

    public function hitungKelulusanPerPeriode(int $periode = 6): array
    {
        $batas = max(1, $periode);

        return SesiUjian::query()
            ->join('slot_ujian', 'slot_ujian.id', '=', 'sesi_ujian.slot_ujian_id')
            ->join('periode_ujian', 'periode_ujian.id', '=', 'slot_ujian.periode_ujian_id')
            ->whereIn('sesi_ujian.status', [StatusSesi::SUBMITTED->value, StatusSesi::TERMINATED->value])
            ->whereNotNull('sesi_ujian.lulus')
            ->select([
                'periode_ujian.id as periode_id',
                'periode_ujian.judul as periode_judul',
                'periode_ujian.tanggal_mulai as periode_tanggal_mulai',
            ])
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN sesi_ujian.lulus = 1 THEN 1 ELSE 0 END) as jumlah_lulus')
            ->groupBy('periode_ujian.id', 'periode_ujian.judul', 'periode_ujian.tanggal_mulai')
            ->orderByDesc('periode_ujian.tanggal_mulai')
            ->orderByDesc('periode_ujian.id')
            ->limit($batas)
            ->get()
            ->reverse()
            ->values()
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
            ->whereRaw('COALESCE(diserahkan_pada, dihentikan_pada, created_at) >= ?', [$mulai]);
    }
}
