<?php

namespace App\Modules\Notifikasi\Repositories\Contracts;

use App\Models\Notifikasi;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

interface NotifikasiRepositoryInterface
{
    /**
     * @return Collection<int, Notifikasi>
     */
    public function ringkasanUntukPengguna(string $penggunaId, int $limit = 8): Collection;

    public function jumlahBelumDibaca(string $penggunaId): int;

    public function paginateUntukPengguna(
        string $penggunaId,
        string $status = 'semua',
        int $perPage = 15,
    ): LengthAwarePaginator;

    public function temukanMilikPengguna(string $id, string $penggunaId): ?Notifikasi;

    public function tandaiDibaca(Notifikasi $notifikasi): void;

    public function tandaiSemuaDibaca(string $penggunaId): int;

    /**
     * @param  array<int, array<string, mixed>>  $baris
     */
    public function buatBanyak(array $baris): int;

    public function hapusDibacaSebelum(Carbon $waktu): int;
}
