<?php

namespace App\Modules\DataInduk\Actions;

use App\Enums\ModeUjian;
use App\Enums\StatusSertifikat;
use App\Enums\StatusSesi;
use App\Enums\TipeNotifikasi;
use App\Exceptions\PesanPenggunaException;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;
use App\Modules\DataInduk\Services\LayananNomorSertifikat;
use App\Modules\Notifikasi\Actions\KirimNotifikasi;
use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\Penilaian\DTOs\HasilPenilaianSesi;
use Illuminate\Support\Facades\DB;

class TerbitkanSertifikat
{
    private const MASA_BERLAKU_HARI = 365;

    public function __construct(
        private SertifikatRepositoryInterface $sertifikatRepo,
        private SesiUjianRepositoryInterface $sesiRepo,
        private LayananNomorSertifikat $layananNomor,
        private KirimNotifikasi $kirimNotifikasi,
    ) {}

    public function execute(SesiUjian $sesi, ?HasilPenilaianSesi $hasil = null): ?Sertifikat
    {
        $lulus = $hasil !== null ? $hasil->lulus : $sesi->lulus;

        if ($lulus !== true || ! $this->bolehDiterbitkan($sesi)) {
            return null;
        }

        $sesi->loadMissing([
            'ujian.programTes',
            'slotUjian.periodeUjian.ujian.programTes',
        ]);

        $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;

        if ($ujian === null || $ujian->mode !== ModeUjian::OFFICIAL) {
            return null;
        }

        return $this->terbitkan($sesi, true);
    }

    public function executeManual(SesiUjian $sesi): Sertifikat
    {
        if ($sesi->status !== StatusSesi::SUBMITTED) {
            throw new PesanPenggunaException('Sesi ujian belum diselesaikan.');
        }

        if ($sesi->lulus !== true) {
            throw new PesanPenggunaException('Sertifikat hanya dapat diterbitkan untuk peserta yang lulus.');
        }

        if ($sesi->status_tinjauan !== null && $sesi->status_tinjauan !== 'sah') {
            throw new PesanPenggunaException('Sertifikat tidak dapat diterbitkan karena hasil ujian tidak sah.');
        }

        if ($sesi->ditandai && $sesi->status_tinjauan !== 'sah') {
            throw new PesanPenggunaException('Sertifikat tidak dapat diterbitkan selama sesi masih menunggu tinjauan pengawas.');
        }

        return DB::transaction(fn (): Sertifikat => $this->terbitkan($sesi, false));
    }

    private function terbitkan(SesiUjian $sesi, bool $otomatis): Sertifikat
    {
        $sesi->loadMissing([
            'ujian.programTes',
            'slotUjian.periodeUjian.ujian.programTes',
        ]);

        $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;

        if ($ujian === null || $ujian->mode !== ModeUjian::OFFICIAL) {
            throw new PesanPenggunaException('Sertifikat hanya diterbitkan untuk ujian resmi.');
        }

        $sertifikat = $this->sertifikatRepo->temukanUntukSesi($sesi->id);

        if ($sertifikat !== null) {
            if ($sertifikat->status === StatusSertifikat::DICABUT) {
                $sertifikat = $this->sertifikatRepo->update($sertifikat, [
                    'status' => StatusSertifikat::AKTIF->value,
                    'dicabut_pada' => null,
                    'dicabut_oleh_id' => null,
                    'alasan_pencabutan' => null,
                ]);

                $this->bersihkanKegagalan($sesi);

                activity()
                    ->performedOn($sertifikat)
                    ->withProperties(['sesi_ujian_id' => $sesi->id])
                    ->log('Sertifikat diaktifkan kembali');

                $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
                    penggunaIds: [$sesi->pengguna_id],
                    tipe: TipeNotifikasi::SERTIFIKAT_TERBIT,
                    judul: 'Sertifikat aktif kembali',
                    pesan: "Sertifikat Anda untuk ujian {$ujian->judul} telah diaktifkan kembali.",
                    url: route('ujian.sertifikat.detail', $sertifikat->id, false),
                    data: ['sertifikat_id' => $sertifikat->id],
                    kunci: "sertifikat-aktif-kembali:{$sertifikat->id}:".($sertifikat->updated_at?->getTimestamp() ?? now()->getTimestamp()),
                ));

                return $sertifikat;
            }

            if ($otomatis) {
                $this->bersihkanKegagalan($sesi);

                return $sertifikat;
            }

            throw new PesanPenggunaException('Sesi ini sudah memiliki sertifikat.');
        }

        $diterbitkanPada = now();

        $sertifikat = $this->sertifikatRepo->create([
            'sesi_ujian_id' => $sesi->id,
            'nomor_sertifikat' => $this->layananNomor->buat($ujian->programTes, $diterbitkanPada),
            'diterbitkan_pada' => $diterbitkanPada,
            'berlaku_hingga' => $diterbitkanPada->copy()->addDays(self::MASA_BERLAKU_HARI)->toDateString(),
            'status' => StatusSertifikat::AKTIF->value,
        ]);

        activity()
            ->performedOn($sertifikat)
            ->event('created')
            ->withProperties([
                'nomor_sertifikat' => $sertifikat->nomor_sertifikat,
                'sesi_ujian_id' => $sesi->id,
                'otomatis' => $otomatis,
            ])
            ->log('Sertifikat diterbitkan');

        $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
            penggunaIds: [$sesi->pengguna_id],
            tipe: TipeNotifikasi::SERTIFIKAT_TERBIT,
            judul: 'Sertifikat terbit',
            pesan: "Sertifikat Anda untuk ujian {$ujian->judul} telah diterbitkan.",
            url: route('ujian.sertifikat.detail', $sertifikat->id, false),
            data: ['sertifikat_id' => $sertifikat->id],
            kunci: "sertifikat-terbit:{$sertifikat->id}",
        ));

        $this->bersihkanKegagalan($sesi);

        return $sertifikat;
    }

    private function bolehDiterbitkan(SesiUjian $sesi): bool
    {
        if ($sesi->status_tinjauan === 'tidak_sah') {
            return false;
        }

        return ! $sesi->ditandai || $sesi->status_tinjauan === 'sah';
    }

    private function bersihkanKegagalan(SesiUjian $sesi): void
    {
        if ($sesi->sertifikat_gagal_pada === null && $sesi->sertifikat_error === null) {
            return;
        }

        $this->sesiRepo->update($sesi->id, [
            'sertifikat_gagal_pada' => null,
            'sertifikat_error' => null,
        ]);
    }
}
