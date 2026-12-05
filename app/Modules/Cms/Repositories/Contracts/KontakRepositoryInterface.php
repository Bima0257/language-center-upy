<?php

namespace App\Modules\Cms\Repositories\Contracts;

use App\Models\Kontak;

interface KontakRepositoryInterface
{
    public function pertama(): ?Kontak;

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): Kontak;

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(Kontak $kontak, array $data): Kontak;
}
