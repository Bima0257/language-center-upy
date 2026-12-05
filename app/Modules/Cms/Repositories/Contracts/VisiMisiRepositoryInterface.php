<?php

namespace App\Modules\Cms\Repositories\Contracts;

use App\Models\VisiMisi;

interface VisiMisiRepositoryInterface
{
    public function pertama(): ?VisiMisi;

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): VisiMisi;

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(VisiMisi $visiMisi, array $data): VisiMisi;
}
