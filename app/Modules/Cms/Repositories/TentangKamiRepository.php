<?php

namespace App\Modules\Cms\Repositories;

use App\Models\TentangKami;
use App\Modules\Cms\Repositories\Contracts\TentangKamiRepositoryInterface;

class TentangKamiRepository implements TentangKamiRepositoryInterface
{
    public function pertama(): ?TentangKami
    {
        return TentangKami::query()->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): TentangKami
    {
        return TentangKami::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(TentangKami $tentang, array $data): TentangKami
    {
        $tentang->update($data);

        return $tentang->fresh();
    }
}
