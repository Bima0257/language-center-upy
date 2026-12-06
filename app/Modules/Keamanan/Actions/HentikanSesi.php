<?php

namespace App\Modules\Keamanan\Actions;

use App\Enums\AlasanSelesaiPart;
use App\Enums\StatusSesi;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiPartUjianRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use Illuminate\Support\Facades\DB;

class HentikanSesi
{
    public function __construct(
        private SesiUjianRepositoryInterface $sesiRepo,
        private SesiPartUjianRepositoryInterface $sesiPartRepo,
    ) {}

    public function execute(string $sesiId, string $alasan): void
    {
        DB::transaction(function () use ($sesiId, $alasan): void {
            $sesi = $this->sesiRepo->temukanUntukUpdate($sesiId);

            if ($sesi->status !== StatusSesi::IN_PROGRESS) {
                throw new \RuntimeException('Hanya sesi ujian yang sedang berjalan yang dapat dihentikan.');
            }

            $alasan = trim($alasan);

            if ($alasan === '') {
                throw new \RuntimeException('Alasan penghentian wajib diisi.');
            }

            $this->sesiPartRepo->selesaikanSemuaTerbuka(
                $sesiId,
                AlasanSelesaiPart::DIBATALKAN,
                now(),
            );

            $this->sesiRepo->update($sesiId, [
                'status' => StatusSesi::TERMINATED,
                'dihentikan_pada' => now(),
                'alasan_penghentian' => $alasan,
                'ditandai' => true,
                'alasan_penandaan' => $alasan,
            ]);

            activity()
                ->performedOn($sesi)
                ->withProperties(['alasan' => $alasan])
                ->log('session_terminated');
        });
    }
}
