<?php

namespace App\Modules\Keamanan\Actions;

use App\Enums\JenisPelanggaran;
use App\Enums\StatusSesi;
use App\Modules\Keamanan\DTOs\HasilPelanggaran;
use App\Modules\Keamanan\Repositories\Contracts\PelanggaranRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CatatPelanggaran
{
    public function __construct(
        private PelanggaranRepositoryInterface $pelanggaranRepo,
        private SesiUjianRepositoryInterface $sesiRepo,
        private KirimNotifikasiPelanggaran $kirimNotifikasiPelanggaran,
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
                    ditandai: $sesi->ditandai,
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
                    ditandai: $sesi->ditandai,
                );
            }

            $jumlahBaru = $sesi->jumlah_pelanggaran + $penambahanPelanggaran;

            $this->pelanggaranRepo->create([
                'sesi_ujian_id' => $sesiId,
                'jenis' => $jenis,
                'tingkat' => $tingkat !== null ? $tingkat->value : 'minor',
                'jumlah_pelanggaran' => $jumlahBaru,
            ]);

            $batasPelanggaran = $sesi->batasPelanggaranMaksimum();
            $batasDilewati = $jumlahBaru > $batasPelanggaran;
            $sesiResmi = $sesi->slot_ujian_id !== null;
            $perluDitandai = $sesiResmi && $batasDilewati && ! $sesi->ditandai;

            $updates = [
                'jumlah_pelanggaran' => $jumlahBaru,
            ];

            if ($perluDitandai) {
                $updates['ditandai'] = true;
                $updates['alasan_penandaan'] = "Pelanggaran melebihi batas {$batasPelanggaran} strike.";
            }

            $this->sesiRepo->update($sesiId, $updates);

            if ($perluDitandai) {
                $this->kirimNotifikasiPelanggaran->execute(
                    $sesi,
                    $jumlahBaru,
                    $batasPelanggaran,
                );
            }

            activity()
                ->performedOn($sesi)
                ->withProperties(['jenis' => $jenis, 'tingkat' => $tingkat?->value, 'pelanggaran' => $jumlahBaru])
                ->log("violation:{$jenis}");

            return new HasilPelanggaran(
                jumlahPelanggaran: $jumlahBaru,
                dihentikan: false,
                sesiAktif: true,
                batasDilewati: $batasDilewati,
                ditandai: $sesi->ditandai || $perluDitandai,
            );
        });
    }
}
