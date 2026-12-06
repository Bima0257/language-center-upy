<?php

namespace App\Modules\Keamanan\Actions;

use App\Enums\AlasanSelesaiPart;
use App\Enums\JenisPelanggaran;
use App\Enums\StatusSesi;
use App\Modules\Keamanan\DTOs\HasilPelanggaran;
use App\Modules\Keamanan\Repositories\Contracts\PelanggaranRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiPartUjianRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CatatPelanggaran
{
    public function __construct(
        private PelanggaranRepositoryInterface $pelanggaranRepo,
        private SesiUjianRepositoryInterface $sesiRepo,
        private SesiPartUjianRepositoryInterface $sesiPartRepo,
    ) {}

    public function execute(string $sesiId, string $jenis): HasilPelanggaran
    {
        return DB::transaction(function () use ($sesiId, $jenis): HasilPelanggaran {
            $sesi = $this->sesiRepo->temukanUntukUpdate($sesiId);

            if ($sesi->status !== StatusSesi::IN_PROGRESS) {
                return new HasilPelanggaran(
                    jumlahPelanggaran: $sesi->jumlah_pelanggaran,
                    dihentikan: false,
                    sesiAktif: false,
                );
            }

            $jenisPelanggaran = JenisPelanggaran::tryFrom($jenis);
            $tingkat = $jenisPelanggaran?->tingkat();
            $penambahanPelanggaran = $tingkat?->penambahanPelanggaran() ?? 1;

            $terbaru = $this->pelanggaranRepo->sudahDicatatSejak(
                $sesiId,
                $jenis,
                now()->subSeconds(5),
            );

            if ($terbaru) {
                return new HasilPelanggaran(
                    jumlahPelanggaran: $sesi->jumlah_pelanggaran,
                    dihentikan: false,
                );
            }

            $jumlahBaru = $sesi->jumlah_pelanggaran + $penambahanPelanggaran;

            $this->pelanggaranRepo->create([
                'sesi_ujian_id' => $sesiId,
                'jenis' => $jenis,
                'tingkat' => $tingkat !== null ? $tingkat->value : 'minor',
                'jumlah_pelanggaran' => $jumlahBaru,
            ]);

            $dihentikan = false;
            $batasPelanggaran = $sesi->batasPelanggaranMaksimum();

            if ($jumlahBaru >= $batasPelanggaran) {
                $this->sesiPartRepo->selesaikanSemuaTerbuka(
                    $sesiId,
                    AlasanSelesaiPart::DIBATALKAN,
                    now(),
                );

                $this->sesiRepo->update($sesiId, [
                    'status' => StatusSesi::TERMINATED,
                    'dihentikan_pada' => now(),
                    'alasan_penghentian' => "Pelanggaran mencapai {$batasPelanggaran} strike.",
                    'jumlah_pelanggaran' => $jumlahBaru,
                    'ditandai' => true,
                    'alasan_penandaan' => "Pelanggaran mencapai {$batasPelanggaran} strike.",
                ]);
                $dihentikan = true;
            } else {
                $this->sesiRepo->update($sesiId, [
                    'jumlah_pelanggaran' => $jumlahBaru,
                ]);
            }

            activity()
                ->performedOn($sesi)
                ->withProperties(['jenis' => $jenis, 'tingkat' => $tingkat?->value, 'pelanggaran' => $jumlahBaru])
                ->log("violation:{$jenis}");

            return new HasilPelanggaran(
                jumlahPelanggaran: $jumlahBaru,
                dihentikan: $dihentikan,
                sesiAktif: ! $dihentikan,
            );
        });
    }
}
