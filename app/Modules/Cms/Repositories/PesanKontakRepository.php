<?php

namespace App\Modules\Cms\Repositories;

use App\Models\PesanKontak;
use App\Modules\Cms\Repositories\Contracts\PesanKontakRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class PesanKontakRepository implements PesanKontakRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $search = trim((string) ($filters['q'] ?? ''));

        return PesanKontak::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('pesan', 'like', "%{$search}%");
                });
            })
            ->when(($filters['status'] ?? null) === 'baru', fn ($query) => $query->whereNull('dibaca_pada'))
            ->when(($filters['status'] ?? null) === 'dibaca', fn ($query) => $query->whereNotNull('dibaca_pada'))
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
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
