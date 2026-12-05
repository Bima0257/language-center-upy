<?php

namespace App\Modules\Cms\Repositories\Contracts;

use App\Models\KeunggulanPlatform;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

interface KeunggulanPlatformRepositoryInterface
{
    /**
     * @return Collection<int, KeunggulanPlatform>
     */
    public function semuaBerurutan(): Collection;

    /**
     * @return Collection<int, KeunggulanPlatform>
     */
    public function semuaAktifBerurutan(): Collection;

    /**
     * @return SupportCollection<int, string>
     */
    public function semuaIdBerurutan(): SupportCollection;

    public function urutanBerikutnya(): int;

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): KeunggulanPlatform;

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(KeunggulanPlatform $keunggulan, array $data): KeunggulanPlatform;

    public function hapus(KeunggulanPlatform $keunggulan): void;

    /**
     * @param  array<int, string>  $idBerurutan
     */
    public function terapkanUrutan(array $idBerurutan): void;
}
