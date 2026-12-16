<?php

namespace App\Modules\Cms\Repositories\Contracts;

use App\Models\PesanKontak;
use Illuminate\Pagination\LengthAwarePaginator;

interface PesanKontakRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): PesanKontak;

    public function tandaiDibaca(PesanKontak $pesanKontak): void;
}
