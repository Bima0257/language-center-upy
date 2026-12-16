<?php

namespace App\Modules\Penjadwalan\Repositories\Contracts;

use App\Models\PeriodeUjian;
use App\Models\SlotUjian;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

interface PenjadwalanRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateSemua(
        array $filters = [],
        int $perPage = 15,
        ?string $programTesId = null,
        ?string $ujianId = null,
    ): LengthAwarePaginator;

    public function paginatorKosong(int $perPage = 15): LengthAwarePaginator;

    /**
     * @return \Illuminate\Support\Collection<string, int>
     */
    public function jumlahPeriodePerProgramTes(): \Illuminate\Support\Collection;

    /**
     * @return \Illuminate\Support\Collection<string, int>
     */
    public function jumlahPeriodePerUjian(?string $programTesId = null): \Illuminate\Support\Collection;

    public function findOrFail(string $id): PeriodeUjian;

    /**
     * @return Collection<int, PeriodeUjian>
     */
    public function semuaAktifDenganUjian(): Collection;

    /**
     * @return Collection<int, PeriodeUjian>
     */
    public function semuaDenganUjian(): Collection;

    /**
     * @return Collection<int, PeriodeUjian>
     */
    public function semuaAktifUntukPendaftaran(
        ?string $kecualiPeriodePendaftaranId = null,
        ?string $programTesId = null,
    ): Collection;

    /**
     * @return Collection<int, PeriodeUjian>
     */
    public function semuaAktifDenganUjianDanSlot(?string $programStudiId = null): Collection;

    /**
     * @return Collection<int, SlotUjian>
     */
    public function slotMendatang(int $batas = 5): Collection;

    /**
     * @return Collection<int, SlotUjian>
     */
    public function slotLandingPublik(int $batas = 5): Collection;

    public function create(array $data): PeriodeUjian;

    public function update(PeriodeUjian $periode, array $data): PeriodeUjian;

    public function delete(PeriodeUjian $periode): void;

    public function memilikiSlot(PeriodeUjian $periode): bool;

    public function memilikiSesiUntukPeriodeUjian(string $periodeUjianId): bool;

    public function memilikiTanggalTumpangTindih(string $ujianId, Carbon $tanggalMulai, Carbon $tanggalSelesai, ?string $kecualiId = null): bool;
}
