<?php

namespace App\Services;

use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\Identity\Repositories\Contracts\AktivitasRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\PendaftaranUjian\Repositories\Contracts\PendaftaranUjianRepositoryInterface;
use App\Modules\PendaftaranUjian\Services\LayananPendaftaranUjian;
use App\Modules\Pengguna\Repositories\Contracts\PenggunaRepositoryInterface;
use App\Modules\Penjadwalan\Repositories\Contracts\PenjadwalanRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;

class LayananDasbor
{
    public function __construct(
        private SesiUjianRepositoryInterface $sesiRepo,
        private UjianRepositoryInterface $ujianRepo,
        private PendaftaranUjianRepositoryInterface $pendaftaranRepo,
        private SertifikatRepositoryInterface $sertifikatRepo,
        private PenjadwalanRepositoryInterface $penjadwalanRepo,
        private PenggunaRepositoryInterface $penggunaRepo,
        private IdentityContract $identity,
        private LayananPendaftaranUjian $layananPendaftaranUjian,
        private AktivitasRepositoryInterface $aktivitasRepo,
    ) {}

    public function dataUntuk(Pengguna $pengguna): array
    {
        $data = [];
        $portal = $this->identity->portalPengguna($pengguna);

        if ($portal === 'peserta') {
            $programStudiId = $pengguna->loadMissing('profilPeserta')->profilPeserta?->program_studi_id;

            $data['jumlahUjianTersedia'] = $this->ujianRepo->hitungTryoutTersedia($programStudiId);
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
            $data['jadwalUjianResmi'] = $this->ringkasanJadwalUjianResmi($pengguna);
        }

        if ($portal === 'admin') {
            $permissions = $this->identity->effectivePermissionNames($pengguna);
            $can = fn (string $permission): bool => in_array($permission, $permissions, true);
            $superadmin = $pengguna->hasRole('superadmin');

            if ($can('pengawas.dasbor')) {
                $data['jumlahSesiAktif'] = $this->sesiRepo->hitungAktif();
            }

            if ($can('pengawas.ditandai')) {
                $data['jumlahSesiDitandai'] = $this->sesiRepo->hitungDitandaiMenungguTinjauan();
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
            }

            if ($can('admin.pendaftaran-ujian.approval')) {
                $data['jumlahPendaftaranPending'] = $this->pendaftaranRepo->hitungPending();
            }

            if ($can('admin.sertifikat.daftar')) {
                $data['jumlahSertifikatBulanIni'] = $this->sertifikatRepo->hitungDiterbitkanBulanIni();
            }

            if ($can('admin.laporan.hasil')) {
                $data['ringkasanKelulusan'] = $this->sesiRepo->ringkasanKelulusanResmi(12);
                $data['trenKelulusan'] = $this->formatTrenKelulusan(
                    $this->sesiRepo->hitungKelulusanPerBulan(12),
                    12,
                );
            }

            if ($superadmin) {
                $data['statistikSistem'] = [
                    'totalPengguna' => $this->penggunaRepo->count(),
                    'penggunaAktif' => $this->penggunaRepo->countAktif(),
                    'totalRole' => $this->identity->jumlahRole(),
                    'aktivitasMingguIni' => $this->aktivitasRepo->hitungAktivitasSejak(now()->subWeek()),
                ];
            }

            if ($can('admin.periode-ujian.daftar') && $can('admin.periode-ujian.detail')) {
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
            }

            if ($can('admin.catatan-aktivitas.daftar')) {
                $data['aktivitasTerbaru'] = $this->aktivitasRepo->aktivitasTerbaru(6, $superadmin)
                    ->map(fn ($log): array => [
                        'id' => $log->id,
                        'causer' => (string) (data_get($log->causer, 'name') ?? 'System'),
                        'event' => $log->event,
                        'description' => $log->description,
                        'created_at' => $log->created_at?->toIso8601String(),
                    ])
                    ->values()
                    ->all();
            }
        }

        return $data;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function ringkasanJadwalUjianResmi(Pengguna $pengguna): array
    {
        $periodeUjian = $this->layananPendaftaranUjian->dataUjianResmi($pengguna)['periodeUjian'];

        return $periodeUjian
            ->flatMap(fn (PeriodeUjian $periode) => $periode->slotUjian->map(fn (SlotUjian $slot): array => [
                'id' => $slot->id,
                'ujian_id' => $periode->ujian->id,
                'ujian' => $periode->ujian->judul,
                'program_tes' => $periode->ujian->programTes->nama,
                'periode' => $periode->judul,
                'tanggal' => $slot->tanggal->toDateString(),
                'waktu_mulai' => $slot->waktu_mulai,
                'waktu_selesai' => $slot->waktu_selesai,
                'kapasitas_peserta' => (int) $slot->kapasitas_peserta,
                'pendaftaran_disetujui_count' => (int) ($slot->getAttribute('pendaftaran_disetujui_count') ?? 0),
                'pendaftaran_pending_count' => (int) ($slot->getAttribute('pendaftaran_pending_count') ?? 0),
                'pendaftaran_terbuka' => (bool) ($slot->getAttribute('pendaftaran_terbuka') ?? false),
                'pendaftaran_status' => $slot->getAttribute('pendaftaran_status'),
                'sesi_aktif_id' => $slot->getAttribute('sesi_aktif_id'),
                'sesi_terakhir_id' => $slot->getAttribute('sesi_terakhir_id'),
                'sesi_terakhir_status' => $slot->getAttribute('sesi_terakhir_status'),
                'sesi_periode_id' => $slot->getAttribute('sesi_periode_id'),
                'sesi_periode_status' => $slot->getAttribute('sesi_periode_status'),
            ]))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{bulan: string, total: int, lulus: int}>  $perBulan
     * @return array{labels: array<int, string>, lulus: array<int, int>, persentase: array<int, int|null>}
     */
    private function formatTrenKelulusan(array $perBulan, int $bulan = 12): array
    {
        $namaBulan = [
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

        $dataPerBulan = collect($perBulan)->keyBy('bulan');
        $awal = now()->startOfMonth()->subMonths(max(1, $bulan) - 1);
        $labels = [];
        $lulus = [];
        $persentase = [];

        for ($i = 0; $i < $bulan; $i++) {
            $tanggal = $awal->copy()->addMonths($i);
            $data = $dataPerBulan->get($tanggal->format('Y-m'));
            $total = (int) ($data['total'] ?? 0);
            $jumlahLulus = (int) ($data['lulus'] ?? 0);

            $labels[] = $namaBulan[(int) $tanggal->format('n')];
            $lulus[] = $jumlahLulus;
            $persentase[] = $total > 0 ? (int) round(($jumlahLulus / $total) * 100) : null;
        }

        return ['labels' => $labels, 'lulus' => $lulus, 'persentase' => $persentase];
    }
}
