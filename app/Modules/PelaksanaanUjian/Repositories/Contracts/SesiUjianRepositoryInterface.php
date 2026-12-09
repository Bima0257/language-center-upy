<?php

namespace App\Modules\PelaksanaanUjian\Repositories\Contracts;

use App\Enums\ModeUjian;
use App\Models\SesiUjian;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface SesiUjianRepositoryInterface
{
    public function findOrFail(string $id): SesiUjian;

    public function temukanHasilUntukPengguna(string $id, string $penggunaId): ?SesiUjian;

    public function temukanUntukUpdate(string $id): SesiUjian;

    public function temukanDenganJawaban(string $id): ?SesiUjian;

    public function temukanDenganJawabanUntukUpdate(string $id): ?SesiUjian;

    public function create(array $data): SesiUjian;

    public function update(string $id, array $data): SesiUjian;

    public function memilikiSesiAktif(string $penggunaId): bool;

    public function temukanSesiAktif(string $penggunaId): ?SesiUjian;

    public function memilikiSesiUntukPeriode(string $penggunaId, string $periodeUjianId): bool;

    public function ambilSesiAktifDenganPeriode(string $periodeUjianId): Collection;

    public function ambilSesiDitandai(bool $sertakanDitinjau = false): Collection;

    public function ambilSesiAktif(): Collection;

    public function ambilSesiBerjalan(): Collection;

    public function terbaruUntukPengguna(string $penggunaId, int $batas = 3): Collection;

    public function sesiUjianUlangUntukPendaftaran(string $penggunaId, string $programTesId): ?SesiUjian;

    public function sesiUntukSlotDanPengguna(string $slotUjianId, string $penggunaId): ?SesiUjian;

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
    public function ringkasanKelulusanResmi(int $bulan = 6): array;

    /**
     * @return array<int, array{id: string, judul: string, tanggal_mulai: string|null, total: int, lulus: int}>
     */
    public function hitungKelulusanPerPeriode(int $periode = 6): array;
}
