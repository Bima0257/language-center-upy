<?php

namespace App\Modules\Penjadwalan\Services;

use App\Models\SlotUjian;
use App\Modules\Penjadwalan\Repositories\Contracts\PenjadwalanRepositoryInterface;

class LayananJadwalLanding
{
    public function __construct(
        private PenjadwalanRepositoryInterface $penjadwalanRepo,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function dataMendatang(int $batas = 5): array
    {
        return $this->penjadwalanRepo->slotLandingPublik($batas)
            ->map(fn (SlotUjian $slot): array => $this->dataJadwal($slot))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function dataJadwal(SlotUjian $slot): array
    {
        $periodeUjian = $slot->periodeUjian;
        $ujian = $periodeUjian->ujian;
        $programTes = $ujian->programTes;
        $periodePendaftaran = $periodeUjian->periodePendaftaran;

        $kapasitas = (int) $slot->kapasitas_peserta;
        $pendaftarAktif = (int) ($slot->getAttribute('pendaftaran_aktif_count') ?? 0);
        $kuotaTersedia = max(0, $kapasitas - $pendaftarAktif);
        $statusPendaftaran = $periodePendaftaran?->status() ?? 'inactive';

        return [
            'id' => $slot->id,
            'tanggal' => $slot->tanggal->toDateString(),
            'tanggal_label' => $slot->tanggal->copy()->locale('id')->translatedFormat('j F Y'),
            'hari_label' => $slot->tanggal->copy()->locale('id')->translatedFormat('l'),
            'waktu_label' => $this->formatWaktu($slot),
            'program_kode' => $programTes->kode,
            'program_nama' => $programTes->nama,
            'periode_judul' => $periodeUjian->judul,
            'kapasitas' => $kapasitas,
            'kuota_tersedia' => $kuotaTersedia,
            'kuota_status' => $this->statusKuota($kapasitas, $kuotaTersedia),
            'label_kuota' => $kuotaTersedia > 0
                ? "{$kuotaTersedia} kuota tersedia"
                : 'Kuota penuh',
            'status_pendaftaran' => $statusPendaftaran,
            'label_tombol' => $this->labelTombol($statusPendaftaran, $kuotaTersedia),
            'bisa_daftar' => $statusPendaftaran === 'open' && $kuotaTersedia > 0,
        ];
    }

    private function formatWaktu(SlotUjian $slot): string
    {
        $mulai = str_replace(':', '.', substr((string) $slot->waktu_mulai, 0, 5));
        $selesai = str_replace(':', '.', substr((string) $slot->waktu_selesai, 0, 5));

        return "{$mulai}–{$selesai} WIB";
    }

    private function statusKuota(int $kapasitas, int $kuotaTersedia): string
    {
        if ($kuotaTersedia <= 0) {
            return 'penuh';
        }

        $batasHampirPenuh = max(1, (int) ceil($kapasitas * 0.2));

        return $kuotaTersedia <= $batasHampirPenuh ? 'hampir_penuh' : 'tersedia';
    }

    private function labelTombol(string $statusPendaftaran, int $kuotaTersedia): string
    {
        if ($statusPendaftaran === 'upcoming') {
            return 'Belum Dibuka';
        }

        if (in_array($statusPendaftaran, ['closed', 'inactive'], true)) {
            return 'Pendaftaran Ditutup';
        }

        if ($kuotaTersedia <= 0) {
            return 'Kuota Penuh';
        }

        return 'Daftar Sekarang';
    }
}
