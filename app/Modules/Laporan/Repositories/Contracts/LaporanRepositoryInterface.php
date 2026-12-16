<?php

namespace App\Modules\Laporan\Repositories\Contracts;

use App\Models\SesiUjian;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

interface LaporanRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filter
     * @return Builder<SesiUjian>
     */
    public function queryIntegritas(array $filter = []): Builder;

    /**
     * @param  array<string, mixed>  $filter
     * @return Builder<SesiUjian>
     */
    public function queryHasil(array $filter = []): Builder;

    /**
     * @param  array<string, mixed>  $filter
     */
    public function paginateIntegritas(array $filter = [], int $perPage = 10): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filter
     */
    public function paginateHasil(array $filter = [], int $perPage = 10): LengthAwarePaginator;
}
