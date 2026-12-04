<?php

namespace App\Services;

use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\PendaftaranUjian\Repositories\Contracts\PendaftaranUjianRepositoryInterface;
use App\Modules\Penjadwalan\Repositories\Contracts\PenjadwalanRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use Spatie\Activitylog\Models\Activity;

class LayananDasbor
{
    private const BULAN_SINGKAT = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    public function __construct(
        private SesiUjianRepositoryInterface $sesiRepo,
        private UjianRepositoryInterface $ujianRepo,
        private PendaftaranUjianRepositoryInterface $pendaftaranRepo,
        private SertifikatRepositoryInterface $sertifikatRepo,
        private PenjadwalanRepositoryInterface $penjadwalanRepo,
    ) {}

    public function dataUntuk(Pengguna $pengguna): array
    {
        $data = [];

        if ($pengguna->hasRole('peserta')) {
            $programStudiId = $pengguna->loadMissing('profilPeserta')->profilPeserta?->program_studi_id;
            $tryoutTersedia = $this->ujianRepo->semuaTryoutTersedia($programStudiId);

            $data['sesiTerbaru'] = $this->sesiRepo->terbaruUntukPengguna($pengguna->id);
            $data['jumlahUjianTersedia'] = $tryoutTersedia->count();
            $data['statistik'] = [
                ...$this->sesiRepo->ringkasanHasilUntukPengguna($pengguna->id),
                'jumlahSertifikat' => $this->sertifikatRepo->hitungUntukPengguna($pengguna->id),
            ];
            $data['ujianMendatang'] = $this->pendaftaranRepo
                ->jadwalMendatangUntukPengguna($pengguna->id)
                ->map(fn (PendaftaranUjian $pendaftaran): array => [
                    'id' => $pendaftaran->id,
                    'judul' => $pendaftaran->slotUjian->periodeUjian->ujian->judul,
                    'program_tes' => $pendaftaran->slotUjian->periodeUjian->ujian->programTes->nama,
                    'tanggal' => $pendaftaran->slotUjian->tanggal->toDateString(),
                    'waktu_mulai' => $pendaftaran->slotUjian->waktu_mulai,
                    'waktu_selesai' => $pendaftaran->slotUjian->waktu_selesai,
                    'status' => $pendaftaran->status->value,
                ])
                ->values()
                ->all();
            $data['ujianDemo'] = $tryoutTersedia
                ->filter(fn (Ujian $ujian): bool => (int) ($ujian->total_soal ?? 0) > 0)
                ->map(fn (Ujian $ujian): array => [
                    'id' => $ujian->id,
                    'judul' => $ujian->judul,
                    'program_tes' => ['nama' => $ujian->programTes->nama],
                    'total_soal' => (int) $ujian->total_soal,
                ])
                ->values()
                ->all();
        }

        if ($pengguna->hasAnyRole(['admin', 'superadmin'])) {
            $data['jumlahSesiAktif'] = $this->sesiRepo->hitungAktif();
            $data['jumlahSesiDitandai'] = $this->sesiRepo->hitungDitandaiMenungguTinjauan();
            $data['jumlahPendaftaranPending'] = $this->pendaftaranRepo->hitungPending();
            $data['jumlahSertifikatBulanIni'] = $this->sertifikatRepo->hitungDiterbitkanBulanIni();
            $data['ringkasanKelulusan'] = $this->sesiRepo->ringkasanKelulusanResmi();
            $data['trenKelulusan'] = $this->formatTrenKelulusan(
                $this->sesiRepo->hitungKelulusanPerBulan(),
            );

            $data['jadwalMendatang'] = $this->penjadwalanRepo->slotMendatang(5)
                ->map(fn (SlotUjian $slot): array => [
                    'id' => $slot->id,
                    'periode_ujian_id' => $slot->periode_ujian_id,
                    'tanggal' => $slot->tanggal->toDateString(),
                    'waktu_mulai' => $slot->waktu_mulai,
                    'waktu_selesai' => $slot->waktu_selesai,
                    'ujian' => (string) (data_get($slot, 'periodeUjian.ujian.judul') ?? '-'),
                    'program_tes' => (string) (data_get($slot, 'periodeUjian.ujian.programTes.nama') ?? '-'),
                    'kapasitas' => (int) $slot->kapasitas_peserta,
                    'pendaftar' => (int) ($slot->getAttribute('pendaftaran_disetujui_count') ?? 0),
                ])
                ->values()
                ->all();

            $data['sesiDitandaiTerbaru'] = $this->sesiRepo->sesiDitandaiTerbaru(5)
                ->map(fn (SesiUjian $sesi): array => [
                    'id' => $sesi->id,
                    'pengguna' => (string) (data_get($sesi, 'pengguna.name') ?? '-'),
                    'ujian' => (string) (data_get($sesi, 'ujian.judul')
                        ?? data_get($sesi, 'slotUjian.periodeUjian.ujian.judul')
                        ?? '-'),
                    'jumlah_pelanggaran' => (int) $sesi->jumlah_pelanggaran,
                    'created_at' => $sesi->created_at?->toIso8601String(),
                ])
                ->values()
                ->all();

            $data['aktivitasTerbaru'] = Activity::query()
                ->with('causer')
                ->latest('created_at')
                ->limit(6)
                ->get()
                ->map(fn (Activity $log): array => [
                    'id' => $log->id,
                    'causer' => (string) (data_get($log->causer, 'name') ?? 'System'),
                    'event' => $log->event,
                    'description' => $log->description,
                    'created_at' => $log->created_at?->toIso8601String(),
                ])
                ->values()
                ->all();
        }

        return $data;
    }

    /**
     * @param  array<string, array{total: int, lulus: int}>  $perBulan
     * @return array{labels: array<int, string>, lulus: array<int, int>, persentase: array<int, int|null>}
     */
    private function formatTrenKelulusan(array $perBulan, int $bulan = 6): array
    {
        $labels = [];
        $lulus = [];
        $persentase = [];
        $mulai = now()->startOfMonth()->subMonths($bulan - 1);

        for ($index = 0; $index < $bulan; $index++) {
            $tanggal = $mulai->copy()->addMonths($index);
            $key = $tanggal->format('Y-m');
            $data = $perBulan[$key] ?? ['total' => 0, 'lulus' => 0];
            $total = (int) $data['total'];
            $jumlahLulus = (int) $data['lulus'];

            $labels[] = self::BULAN_SINGKAT[(int) $tanggal->format('n')].' '.$tanggal->format('Y');
            $lulus[] = $jumlahLulus;
            $persentase[] = $total > 0 ? (int) round(($jumlahLulus / $total) * 100) : null;
        }

        return ['labels' => $labels, 'lulus' => $lulus, 'persentase' => $persentase];
    }
}
