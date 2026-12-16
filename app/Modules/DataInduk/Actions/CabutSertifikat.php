<?php

namespace App\Modules\DataInduk\Actions;

use App\Enums\StatusSertifikat;
use App\Enums\TipeNotifikasi;
use App\Exceptions\PesanPenggunaException;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;
use App\Modules\Notifikasi\Actions\KirimNotifikasi;
use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;
use Illuminate\Support\Str;

class CabutSertifikat
{
    public function __construct(
        private SertifikatRepositoryInterface $sertifikatRepo,
        private KirimNotifikasi $kirimNotifikasi,
    ) {}

    public function execute(SesiUjian $sesi, string $alasan, ?string $dicabutOlehId = null): ?Sertifikat
    {
        $alasan = trim(strip_tags($alasan));

        if ($alasan === '') {
            throw new PesanPenggunaException('Alasan pencabutan wajib diisi.');
        }

        $alasan = Str::limit($alasan, 500);

        $sertifikat = $this->sertifikatRepo->temukanUntukSesi($sesi->id);

        if ($sertifikat === null) {
            return null;
        }

        if ($sertifikat->status === StatusSertifikat::DICABUT) {
            return $sertifikat;
        }

        $sertifikat = $this->sertifikatRepo->update($sertifikat, [
            'status' => StatusSertifikat::DICABUT->value,
            'dicabut_pada' => now(),
            'dicabut_oleh_id' => $dicabutOlehId,
            'alasan_pencabutan' => $alasan,
        ]);

        activity()
            ->performedOn($sertifikat)
            ->withProperties([
                'sesi_ujian_id' => $sesi->id,
                'alasan' => $alasan,
                'dicabut_oleh_id' => $dicabutOlehId,
            ])
            ->log('Sertifikat dicabut');

        $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
            penggunaIds: [$sesi->pengguna_id],
            tipe: TipeNotifikasi::SERTIFIKAT_DICABUT,
            judul: 'Sertifikat dicabut',
            pesan: "Sertifikat Anda telah dicabut. Alasan: {$alasan}",
            url: route('ujian.sertifikat', absolute: false),
            data: ['sertifikat_id' => $sertifikat->id],
            kunci: "sertifikat-dicabut:{$sertifikat->id}:".($sertifikat->dicabut_pada?->getTimestamp() ?? now()->getTimestamp()),
        ));

        return $sertifikat;
    }
}
