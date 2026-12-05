<?php

namespace App\Modules\Cms\Repositories;

use App\Models\PesanKontak;
use App\Modules\Cms\Repositories\Contracts\PesanKontakRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class PesanKontakRepository implements PesanKontakRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return PesanKontak::query()
            ->latest('created_at')
            ->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): PesanKontak
    {
        return PesanKontak::query()->create($data);
    }

    public function tandaiDibaca(PesanKontak $pesanKontak): void
    {
        $pesanKontak->update(['dibaca_pada' => now()]);
    }
}
