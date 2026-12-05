<?php

namespace App\Modules\Cms\Repositories;

use App\Models\VisiMisi;
use App\Modules\Cms\Repositories\Contracts\VisiMisiRepositoryInterface;

class VisiMisiRepository implements VisiMisiRepositoryInterface
{
    public function pertama(): ?VisiMisi
    {
        return VisiMisi::query()->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): VisiMisi
    {
        return VisiMisi::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(VisiMisi $visiMisi, array $data): VisiMisi
    {
        $visiMisi->update($data);

        return $visiMisi->fresh();
    }
}
