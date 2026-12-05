<?php

namespace App\Modules\Cms\Repositories\Contracts;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

interface FaqRepositoryInterface
{
    /**
     * @return Collection<int, Faq>
     */
    public function semuaBerurutan(): Collection;

    /**
     * @return Collection<int, Faq>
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
    public function simpan(array $data): Faq;

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(Faq $faq, array $data): Faq;

    public function hapus(Faq $faq): void;

    /**
     * @param  array<int, string>  $idBerurutan
     */
    public function terapkanUrutan(array $idBerurutan): void;
}
