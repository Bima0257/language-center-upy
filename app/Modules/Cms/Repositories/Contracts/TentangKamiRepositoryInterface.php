<?php

namespace App\Modules\Cms\Repositories\Contracts;

use App\Models\TentangKami;

interface TentangKamiRepositoryInterface
{
    public function pertama(): ?TentangKami;

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): TentangKami;

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(TentangKami $tentang, array $data): TentangKami;
}
