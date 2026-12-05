<?php

namespace App\Modules\Cms\Repositories\Contracts;

use App\Models\PesanKontak;
use Illuminate\Pagination\LengthAwarePaginator;

interface PesanKontakRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): PesanKontak;

    public function tandaiDibaca(PesanKontak $pesanKontak): void;
}
