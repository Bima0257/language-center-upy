<?php

namespace App\Modules\Cms\Repositories\Contracts;

use App\Models\SlideHero;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

interface SlideHeroRepositoryInterface
{
    /**
     * @return Collection<int, SlideHero>
     */
    public function semuaBerurutan(): Collection;

    /**
     * @return Collection<int, SlideHero>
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
    public function simpan(array $data): SlideHero;

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(SlideHero $slide, array $data): SlideHero;

    public function hapus(SlideHero $slide): void;

    /**
     * @param  array<int, string>  $idBerurutan
     */
    public function terapkanUrutan(array $idBerurutan): void;
}
