<?php

namespace App\Modules\Cms\Repositories\Contracts;

use App\Models\LangkahAlurTes;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

interface LangkahAlurTesRepositoryInterface
{
    /**
     * @return Collection<int, LangkahAlurTes>
     */
    public function semuaBerurutan(): Collection;

    /**
     * @return Collection<int, LangkahAlurTes>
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
    public function simpan(array $data): LangkahAlurTes;

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(LangkahAlurTes $langkah, array $data): LangkahAlurTes;

    public function hapus(LangkahAlurTes $langkah): void;

    /**
     * @param  array<int, string>  $idBerurutan
     */
    public function terapkanUrutan(array $idBerurutan): void;
}
