<?php

namespace App\Modules\Penjadwalan\Repositories;

use App\Enums\StatusPendaftaranUjian;
use App\Models\SlotUjian;
use App\Modules\Penjadwalan\Repositories\Contracts\SlotUjianRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class SlotUjianRepository implements SlotUjianRepositoryInterface
{
    public function findOrFail(string $id): SlotUjian
    {
        return SlotUjian::with([
            'periodeUjian.periodePendaftaran',
            'periodeUjian.ujian.programTes',
            'periodeUjian.ujian.programStudi:id,nama',
        ])->findOrFail($id);
    }

    public function temukanUntukUpdate(string $id): SlotUjian
    {
        return SlotUjian::with([
            'periodeUjian.periodePendaftaran',
            'periodeUjian.ujian.programTes',
            'periodeUjian.ujian.programStudi:id,nama',
        ])
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function temukanDenganPeriodeUjian(string $periodeUjianId): Collection
    {
        return SlotUjian::withCount([
            'sesiUjian',
            'pendaftaranUjian',
            'pendaftaranUjian as pendaftaran_disetujui_count' => fn ($query) => $query->where(
                'status',
                StatusPendaftaranUjian::APPROVED,
            ),
        ])
            ->where('periode_ujian_id', $periodeUjianId)
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai')
            ->get();
    }

    public function semuaDenganPeriodeUjian(): Collection
    {
        return SlotUjian::with('periodeUjian.ujian.programTes')
            ->orderByDesc('tanggal')
            ->orderBy('waktu_mulai')
            ->get();
    }

    public function create(array $data): SlotUjian
    {
        return SlotUjian::create($data);
    }

    public function update(SlotUjian $slotUjian, array $data): SlotUjian
    {
        $slotUjian->update($data);

        return $slotUjian->fresh();
    }

    public function delete(SlotUjian $slotUjian): void
    {
        $slotUjian->delete();
    }

    public function memilikiSesi(SlotUjian $slotUjian): bool
    {
        return $slotUjian->sesiUjian()->exists();
    }

    public function memilikiPendaftaran(SlotUjian $slotUjian): bool
    {
        return $slotUjian->pendaftaranUjian()->exists();
    }

    public function hitungPendaftaranDisetujui(SlotUjian $slotUjian): int
    {
        return $slotUjian->pendaftaranUjian()
            ->where('status', StatusPendaftaranUjian::APPROVED)
            ->count();
    }

    public function memilikiWaktuTumpangTindih(string $periodeUjianId, Carbon $tanggal, string $waktuMulai, string $waktuSelesai, ?string $kecualiId = null): bool
    {
        return SlotUjian::query()
            ->where('periode_ujian_id', $periodeUjianId)
            ->whereDate('tanggal', $tanggal->toDateString())
            ->where('aktif', true)
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->where('waktu_mulai', '<', $waktuSelesai)
            ->where('waktu_selesai', '>', $waktuMulai)
            ->lockForUpdate()
            ->first(['id']) !== null;
    }
}
