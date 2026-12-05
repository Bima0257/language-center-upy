<?php

namespace App\Modules\Cms\Repositories;

use App\Models\Kontak;
use App\Modules\Cms\Repositories\Contracts\KontakRepositoryInterface;

class KontakRepository implements KontakRepositoryInterface
{
    public function pertama(): ?Kontak
    {
        return Kontak::query()->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): Kontak
    {
        return Kontak::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(Kontak $kontak, array $data): Kontak
    {
        $kontak->update($data);

        return $kontak->fresh();
    }
}
