<?php

namespace App\Modules\Keamanan\Actions;

use App\Enums\AlasanSelesaiPart;
use App\Enums\StatusSesi;
use App\Enums\TipeNotifikasi;
use App\Exceptions\PesanPenggunaException;
use App\Modules\Notifikasi\Actions\KirimNotifikasi;
use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiPartUjianRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HentikanSesi
{
    public function __construct(
        private SesiUjianRepositoryInterface $sesiRepo,
        private SesiPartUjianRepositoryInterface $sesiPartRepo,
        private KirimNotifikasi $kirimNotifikasi,
    ) {}

    public function execute(string $sesiId, string $alasan): void
    {
        DB::transaction(function () use ($sesiId, $alasan): void {
            $sesi = $this->sesiRepo->temukanUntukUpdate($sesiId);

            if ($sesi->status !== StatusSesi::IN_PROGRESS) {
                throw new PesanPenggunaException('Hanya sesi ujian yang sedang berjalan yang dapat dihentikan.');
            }

            $alasan = Str::limit(strip_tags(trim($alasan)), 255);

            if ($alasan === '') {
                throw new PesanPenggunaException('Alasan penghentian wajib diisi.');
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

            $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
                penggunaIds: [$sesi->pengguna_id],
                tipe: TipeNotifikasi::SESI_DIHENTIKAN,
                judul: 'Sesi ujian dihentikan',
                pesan: "Sesi ujian Anda dihentikan oleh pengawas. Alasan: {$alasan}",
                url: route('dasbor', absolute: false),
                kunci: "sesi-dihentikan:{$sesi->id}",
                data: ['sesi_ujian_id' => $sesi->id],
            ));
        });
    }
}
