<?php

namespace App\Modules\Laporan\Repositories\Contracts;

use App\Models\SesiUjian;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface LaporanRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filter
     * @return Builder<SesiUjian>
     */
    public function queryIntegritas(array $filter = []): Builder;

    /**
     * @param  array<string, mixed>  $filter
     * @return Collection<int, SesiUjian>
     */
    public function ambilSesiUntukCetak(array $filter = []): Collection;

    /**
     * @param  array<string, mixed>  $filter
     * @return Builder<SesiUjian>
     */
    public function queryHasil(array $filter = []): Builder;

    /**
     * @param  array<string, mixed>  $filter
     * @return Collection<int, SesiUjian>
     */
    public function ambilHasilUntukCetak(array $filter = []): Collection;

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, array{jumlah_peserta: int, jumlah_hasil: int}>
     */
    public function ringkasanHasilPerProgramTes(array $filter = []): array;

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, array{jumlah_peserta: int, jumlah_sesi: int}>
     */
    public function ringkasanSesiPerProgramTes(array $filter = []): array;

    /**
     * @param  array<string, mixed>  $filter
     */
    public function paginateIntegritas(array $filter = [], int $perPage = 10): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filter
     */
    public function paginateHasil(array $filter = [], int $perPage = 10): LengthAwarePaginator;
}
