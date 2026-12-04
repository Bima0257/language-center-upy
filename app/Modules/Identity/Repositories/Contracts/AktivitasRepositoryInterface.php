<?php

namespace App\Modules\Identity\Repositories\Contracts;

use App\Models\Pengguna;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AktivitasRepositoryInterface
{
    public function penggunaDenganAktivitas(array $filters, int $perPage = 10): LengthAwarePaginator;

    public function logAktivitas(array $filters, int $perPage = 25): LengthAwarePaginator;

    public function temukanPengguna(string $id): ?Pengguna;
}
