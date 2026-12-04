<?php

namespace App\Modules\DataInduk\Actions;

use App\Enums\StatusSertifikat;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;

class CabutSertifikat
{
    public function __construct(
        private SertifikatRepositoryInterface $sertifikatRepo,
    ) {}

    public function execute(SesiUjian $sesi, string $alasan, ?string $dicabutOlehId = null): ?Sertifikat
    {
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

        return $sertifikat;
    }
}
