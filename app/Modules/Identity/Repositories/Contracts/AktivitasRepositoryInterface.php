<?php

namespace App\Modules\Identity\Repositories\Contracts;

use App\Models\Pengguna;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

interface AktivitasRepositoryInterface
{
    public function penggunaDenganAktivitas(
        array $filters,
        int $perPage = 10,
        bool $sertakanSuperadmin = false,
    ): LengthAwarePaginator;

    public function logAktivitas(
        array $filters,
        int $perPage = 25,
        bool $sertakanSuperadmin = false,
    ): LengthAwarePaginator;

    public function temukanPengguna(string $id): ?Pengguna;

    /**
     * @return array<int, string>
     */
    public function daftarEvent(bool $sertakanSuperadmin = false): array;

    /**
     * @return array<int, string>
     */
    public function daftarSubjectType(bool $sertakanSuperadmin = false): array;

    /**
     * @return Collection<int, Activity>
     */
    public function aktivitasTerbaru(int $batas = 6, bool $sertakanSuperadmin = false): Collection;

    public function hitungAktivitasSejak(Carbon $waktu): int;
}
