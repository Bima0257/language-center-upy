<?php

namespace App\Modules\PelaksanaanUjian\Actions;

use App\Enums\AlasanSelesaiPart;
use App\Enums\StatusSesi;
use App\Exceptions\PesanPenggunaException;
use App\Models\SesiUjian;
use App\Modules\Keamanan\Services\LayananKeamanan;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiPartUjianRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use Illuminate\Support\Facades\DB;

class TinggalkanTryout
{
    public function __construct(
        private SesiUjianRepositoryInterface $sesiRepo,
        private SesiPartUjianRepositoryInterface $sesiPartRepo,
        private LayananKeamanan $keamanan,
    ) {}

    public function execute(string $sesiId): void
    {
        $sesi = DB::transaction(function () use ($sesiId): SesiUjian {
            $sesi = $this->sesiRepo->temukanUntukUpdate($sesiId);

            if ($sesi->slot_ujian_id !== null) {
                throw new PesanPenggunaException('Ujian resmi tidak dapat keluar melalui fitur tryout.');
            }

            if ($sesi->status !== StatusSesi::IN_PROGRESS) {
                throw new PesanPenggunaException('Sesi tryout sudah tidak aktif.');
            }

            $sekarang = now();

            $this->sesiPartRepo->selesaikanSemuaTerbuka(
                $sesi->id,
                AlasanSelesaiPart::DIBATALKAN,
                $sekarang,
            );

            return $this->sesiRepo->update($sesi->id, [
                'status' => StatusSesi::TERMINATED,
                'dihentikan_pada' => $sekarang,
                'alasan_penghentian' => 'Peserta keluar dari tryout.',
            ]);
        });

        $this->keamanan->catatPeristiwaSistem($sesi->id, 'tryout_exited');
    }
}
