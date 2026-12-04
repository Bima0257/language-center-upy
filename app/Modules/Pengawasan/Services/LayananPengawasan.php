<?php

namespace App\Modules\Pengawasan\Services;

use App\Models\SesiUjian;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use Illuminate\Support\Collection;

class LayananPengawasan
{
    public function __construct(
        private SesiUjianRepositoryInterface $sesiRepo,
    ) {}

    public function ambilSesiAktif(): Collection
    {
        return $this->lengkapiBatasPelanggaran($this->sesiRepo->ambilSesiAktif());
    }

    public function ambilSesiDitandai(bool $sertakanDitinjau = false): Collection
    {
        return $this->lengkapiBatasPelanggaran($this->sesiRepo->ambilSesiDitandai($sertakanDitinjau));
    }

    private function lengkapiBatasPelanggaran(Collection $sesi): Collection
    {
        return $sesi->each(fn (SesiUjian $item) => $item->setAttribute(
            'batas_pelanggaran',
            $item->batasPelanggaranMaksimum(),
        ));
    }
}
