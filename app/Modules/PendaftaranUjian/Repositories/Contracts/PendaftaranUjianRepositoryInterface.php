<?php

namespace App\Modules\PendaftaranUjian\Repositories\Contracts;

use App\Models\PendaftaranUjian;
use App\Models\SlotUjian;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

interface PendaftaranUjianRepositoryInterface
{
    public function temukan(string $id): PendaftaranUjian;

    public function temukanUntukPengguna(string $id, string $penggunaId): PendaftaranUjian;

    public function temukanUntukPenggunaUntukUpdate(string $id, string $penggunaId): PendaftaranUjian;

    /**
     * Riwayat pendaftaran yang ditampilkan ke pengguna, termasuk yang dibatalkan.
     */
    public function riwayatUntukPengguna(string $penggunaId, int $perPage = 15): LengthAwarePaginator;

    /**
     * Pendaftaran aktif pengguna yang jadwal ujiannya belum lewat.
     *
     * @return Collection<int, PendaftaranUjian>
     */
    public function jadwalMendatangUntukPengguna(string $penggunaId, int $batas = 3): Collection;

    /**
     * Pendaftaran disetujui untuk slot ujian pada tanggal tertentu.
     *
     * @return Collection<int, PendaftaranUjian>
     */
    public function pendaftaranUntukPengingat(string $tanggal): Collection;

    public function temukanUntukSlotDanPengguna(string $slotUjianId, string $penggunaId): ?PendaftaranUjian;

    public function temukanDenganBuktiPembayaran(string $path): ?PendaftaranUjian;

    /**
     * @return Collection<int, PendaftaranUjian>
     */
    public function retakeUntukSesi(string $sesiUjianId): Collection;

    public function temukanUntukUpdate(string $id): PendaftaranUjian;

    public function buat(array $data): PendaftaranUjian;

    public function perbarui(PendaftaranUjian $pendaftaran, array $data): PendaftaranUjian;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateNilaiOffline(array $filters, int $perPage = 15): \Illuminate\Pagination\LengthAwarePaginator;

    /**
     * @return SupportCollection<string, int>
     */
    public function jumlahPesertaOfflinePerProgramTes(): SupportCollection;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function ringkasanStatusPerUjian(array $filters, int $perPage = 15): LengthAwarePaginator;

    /**
     * @return Collection<int, PendaftaranUjian>
     */
    public function pendingUntukUjian(string $ujianId): Collection;

    public function hitungPending(): int;

    /**
     * @return array<string, int>
     */
    public function hitungPerBulan(int $bulan = 6): array;

    /**
     * @return SupportCollection<int, array{id: string, kode: string, nama: string, jumlahUjian: int}>
     */
    public function ringkasanPesertaPerProgramTes(): SupportCollection;

    public function hitungDisetujui(string $slotUjianId): int;

    public function hitungPendaftaranAktif(string $slotUjianId, ?string $kecualiId = null): int;

    public function memilikiAktifUntukUjian(string $penggunaId, string $ujianId, ?string $kecualiId = null): bool;

    public function memilikiNoShowUntukUjian(string $penggunaId, string $ujianId): bool;

    public function temukanBentrokJadwal(string $penggunaId, SlotUjian $slotUjian, ?string $kecualiId = null): ?PendaftaranUjian;

    /**
     * @return Collection<int, PendaftaranUjian>
     */
    public function kandidatNoShow(int $batas = 200): Collection;

    /**
     * @return Collection<int, PendaftaranUjian>
     */
    public function kandidatPendingLewatSlot(int $batas = 200): Collection;

    public function memilikiUntukPeriodeUjian(string $periodeUjianId): bool;

    /**
     * @param  array<int, string>  $slotUjianIds
     * @return array<string, array{jumlahPendaftaran: int, pendingCount: int, approvedCount: int, rejectedCount: int, cancelledCount: int, expiredCount: int}>
     */
    public function ringkasanStatusPerSlot(array $slotUjianIds): array;

    /**
     * Pendaftaran PENDING/APPROVED dalam periode, termasuk yang sesinya sudah selesai.
     */
    public function memilikiAktifDalamPeriode(string $penggunaId, string $periodeUjianId, ?string $kecualiId = null): bool;

    /**
     * @param  array<int, string>  $slotUjianIds
     * @return array<string, array{id: string, status: string}>
     */
    public function statusUntukSlot(string $penggunaId, array $slotUjianIds): array;
}
