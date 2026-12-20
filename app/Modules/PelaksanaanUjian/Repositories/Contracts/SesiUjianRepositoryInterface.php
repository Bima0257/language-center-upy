<?php

namespace App\Modules\PelaksanaanUjian\Repositories\Contracts;

use App\Enums\ModeUjian;
use App\Models\SesiUjian;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

interface SesiUjianRepositoryInterface
{
    public function findOrFail(string $id): SesiUjian;

    public function temukanHasilUntukPengguna(string $id, string $penggunaId): ?SesiUjian;

    public function temukanUntukUpdate(string $id): SesiUjian;

    public function temukanDenganJawaban(string $id): ?SesiUjian;

    public function temukanDenganJawabanUntukUpdate(string $id): ?SesiUjian;

    /**
     * @return LazyCollection<int, SesiUjian>
     */
    public function sesiTersubmitUntukBankSoal(string $bankSoalId): LazyCollection;

    public function create(array $data): SesiUjian;

    public function update(string $id, array $data): SesiUjian;

    public function memilikiSesiAktif(string $penggunaId): bool;

    public function temukanSesiAktif(string $penggunaId): ?SesiUjian;

    public function memilikiSesiUntukPeriode(string $penggunaId, string $periodeUjianId): bool;

    public function ambilSesiAktifDenganPeriode(string $periodeUjianId): Collection;

    public function ambilSesiDitandai(bool $sertakanDitinjau = false): Collection;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateSesiDitandai(bool $sertakanDitinjau = false, array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function ambilSesiAktif(): Collection;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateSesiAktif(array $filters = [], int $perPage = 10): LengthAwarePaginator;

    public function ambilSesiBerjalan(): Collection;

    public function terbaruUntukPengguna(string $penggunaId, int $batas = 3): Collection;

    public function sesiUjianUlangUntukPendaftaran(string $penggunaId, string $programTesId): ?SesiUjian;

    public function sesiUntukSlotDanPengguna(string $slotUjianId, string $penggunaId): ?SesiUjian;

    public function sesiUntukSlotDanPenggunaUntukUpdate(string $slotUjianId, string $penggunaId): ?SesiUjian;

    /**
     * @param  array<int, string>  $slotUjianIds
     * @return array<string, array{id: string, status: string, slot_ujian_id: string}>
     */
    public function sesiTerakhirPerSlot(string $penggunaId, array $slotUjianIds): array;

    /**
     * @param  array<int, string>  $periodeUjianIds
     * @return array<string, array{id: string, status: string, slot_ujian_id: string}>
     */
    public function sesiTerakhirPerPeriode(string $penggunaId, array $periodeUjianIds): array;

    public function temukanDenganSwafoto(string $path): ?SesiUjian;

    public function sesiSudahDimulaiUntukSlot(string $slotUjianId, string $penggunaId, ?string $kecualiSesiId = null): bool;

    public function sesiLayakSertifikat(int $batas = 100): Collection;

    /**
     * @return array{tryoutSelesai: int, ujianResmiSelesai: int, rataRataSkor: float|null}
     */
    public function ringkasanHasilUntukPengguna(string $penggunaId): array;

    public function paginateRiwayatUntukPengguna(
        string $penggunaId,
        ModeUjian $mode,
        ?string $pencarian,
        int $perHalaman = 10,
    ): LengthAwarePaginator;

    /**
     * @param  array<int, string>  $slotUjianIds
     * @param  array<int, string>  $penggunaIds
     * @return Collection<int, SesiUjian>
     */
    public function nilaiUntukSlotDanPengguna(array $slotUjianIds, array $penggunaIds): Collection;

    public function riwayatUntukPeserta(string $penggunaId): Collection;

    public function hitungAktif(): int;

    public function hitungDitandaiMenungguTinjauan(): int;

    /**
     * @return Collection<int, SesiUjian>
     */
    public function sesiDitandaiTerbaru(int $batas = 5): Collection;

    /**
     * @return array<string, int>
     */
    public function hitungPerBulan(int $bulan = 6): array;

    /**
     * @return array{total: int, peserta: int, lulus: int, tidak_lulus: int, persentase: int|null}
     */
    public function ringkasanKelulusanResmi(int $bulan = 12): array;

    /**
     * @return array<int, array{bulan: string, total: int, lulus: int}>
     */
    public function hitungKelulusanPerBulan(int $bulan = 12): array;
}
