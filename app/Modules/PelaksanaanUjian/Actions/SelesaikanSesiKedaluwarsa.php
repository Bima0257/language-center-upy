<?php

namespace App\Modules\PelaksanaanUjian\Actions;

use App\Enums\AlasanSelesaiPart;
use App\Enums\StatusSesi;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

class SelesaikanSesiKedaluwarsa
{
    public function __construct(
        private SesiUjianRepositoryInterface $sesiRepo,
        private AkhiriSesiKarenaWaktu $akhiriSesi,
    ) {}

    /**
     * @return array{ditutup: int, gagal: int}
     */
    public function execute(): array
    {
        $hasil = [
            'ditutup' => 0,
            'gagal' => 0,
        ];

        foreach ($this->sesiRepo->ambilSesiBerjalan() as $sesi) {
            $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;

            if ($ujian === null || $sesi->dimulai_pada === null) {
                continue;
            }

            $batas = $sesi->dimulai_pada->copy()->addMinutes((int) $ujian->durasi_menit);

            if (now()->lt($batas)) {
                continue;
            }

            try {
                $this->akhiriSesi->execute($sesi->id, AlasanSelesaiPart::WAKTU_HABIS);

                $statusTerkini = $this->sesiRepo->findOrFail($sesi->id)->status;

                if ($statusTerkini === StatusSesi::SUBMITTED) {
                    $hasil['ditutup']++;
                } else {
                    $hasil['gagal']++;
                }
            } catch (Throwable $exception) {
                $hasil['gagal']++;

                Log::error('Gagal menutup sesi ujian yang kedaluwarsa.', [
                    'sesi_ujian_id' => $sesi->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $hasil;
    }
}
