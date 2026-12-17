<?php

namespace App\Modules\PelaksanaanUjian\Repositories;

use App\Models\PemutaranAudioSesi;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\PemutaranAudioSesiRepositoryInterface;
use Illuminate\Support\Str;

class PemutaranAudioSesiRepository implements PemutaranAudioSesiRepositoryInterface
{
    public function materiIdsUntukSesi(string $sesiId): array
    {
        return PemutaranAudioSesi::query()
            ->where('sesi_ujian_id', $sesiId)
            ->orderBy('diputar_pada')
            ->pluck('materi_soal_id')
            ->all();
    }

    public function catatPemutaran(string $sesiId, string $materiId): bool
    {
        return PemutaranAudioSesi::query()->insertOrIgnore([
            'id' => (string) Str::uuid(),
            'sesi_ujian_id' => $sesiId,
            'materi_soal_id' => $materiId,
            'diputar_pada' => now(),
        ]) > 0;
    }
}
