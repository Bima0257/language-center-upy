<?php

namespace App\Modules\Pengawasan\Services;

use App\Models\SesiUjian;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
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

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateSesiAktif(array $filters, int $perPage): LengthAwarePaginator
    {
        $paginator = $this->sesiRepo->paginateSesiAktif($filters, $perPage);
        $this->lengkapiBatasPelanggaran(collect($paginator->items()));

        return $paginator;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateSesiDitandai(bool $sertakanDitinjau = false, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $paginator = $this->sesiRepo->paginateSesiDitandai($sertakanDitinjau, $filters, $perPage);
        $this->lengkapiBatasPelanggaran(collect($paginator->items()));

        return $paginator;
    }

    private function lengkapiBatasPelanggaran(Collection $sesi): Collection
    {
        return $sesi->each(fn (SesiUjian $item) => $item->setAttribute(
            'batas_pelanggaran',
            $item->batasPelanggaranMaksimum(),
        ));
    }
}
