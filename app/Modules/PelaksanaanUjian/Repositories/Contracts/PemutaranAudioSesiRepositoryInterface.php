<?php

namespace App\Modules\PelaksanaanUjian\Repositories\Contracts;

interface PemutaranAudioSesiRepositoryInterface
{
    /**
     * @return array<int, string>
     */
    public function materiIdsUntukSesi(string $sesiId): array;

    /**
     * @return bool True jika pemutaran baru berhasil dicatat.
     */
    public function catatPemutaran(string $sesiId, string $materiId): bool;
}
