<?php

namespace App\Modules\Notifikasi\Repositories;

use App\Models\Notifikasi;
use App\Modules\Notifikasi\Repositories\Contracts\NotifikasiRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class NotifikasiRepository implements NotifikasiRepositoryInterface
{
    public function ringkasanUntukPengguna(string $penggunaId, int $limit = 8): Collection
    {
        return Notifikasi::query()
            ->where('pengguna_id', $penggunaId)
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }

    public function jumlahBelumDibaca(string $penggunaId): int
    {
        return Notifikasi::query()
            ->where('pengguna_id', $penggunaId)
            ->whereNull('dibaca_pada')
            ->count();
    }

    public function paginateUntukPengguna(
        string $penggunaId,
        string $status = 'semua',
        int $perPage = 15,
    ): LengthAwarePaginator {
        return Notifikasi::query()
            ->where('pengguna_id', $penggunaId)
            ->when($status === 'belum', fn ($query) => $query->whereNull('dibaca_pada'))
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function temukanMilikPengguna(string $id, string $penggunaId): ?Notifikasi
    {
        return Notifikasi::query()
            ->where('id', $id)
            ->where('pengguna_id', $penggunaId)
            ->first();
    }

    public function tandaiDibaca(Notifikasi $notifikasi): void
    {
        if ($notifikasi->dibaca_pada !== null) {
            return;
        }

        $notifikasi->update(['dibaca_pada' => now()]);
    }

    public function tandaiSemuaDibaca(string $penggunaId): int
    {
        return Notifikasi::query()
            ->where('pengguna_id', $penggunaId)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $baris
     */
    public function buatBanyak(array $baris): int
    {
        if ($baris === []) {
            return 0;
        }

        return Notifikasi::query()->insertOrIgnore($baris);
    }

    public function hapusDibacaSebelum(Carbon $waktu): int
    {
        return Notifikasi::query()
            ->whereNotNull('dibaca_pada')
            ->where('dibaca_pada', '<', $waktu)
            ->delete();
    }
}
