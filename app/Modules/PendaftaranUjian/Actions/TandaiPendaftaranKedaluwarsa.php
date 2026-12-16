<?php

namespace App\Modules\PendaftaranUjian\Actions;

use App\Enums\StatusPendaftaranUjian;
use App\Enums\TipeNotifikasi;
use App\Models\PendaftaranUjian;
use App\Models\SlotUjian;
use App\Modules\Notifikasi\Actions\KirimNotifikasi;
use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\PendaftaranUjian\Repositories\Contracts\PendaftaranUjianRepositoryInterface;
use App\Modules\Pengguna\Repositories\Contracts\PenggunaRepositoryInterface;
use App\Modules\Penjadwalan\Repositories\Contracts\SlotUjianRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TandaiPendaftaranKedaluwarsa
{
    private const GRACE_MENIT = 5;

    public function __construct(
        private PendaftaranUjianRepositoryInterface $pendaftaranRepo,
        private PenggunaRepositoryInterface $penggunaRepo,
        private SlotUjianRepositoryInterface $slotRepo,
        private SesiUjianRepositoryInterface $sesiRepo,
        private KirimNotifikasi $kirimNotifikasi,
    ) {}

    /**
     * @return array{no_show: int, pending_dibatalkan: int}
     */
    public function execute(): array
    {
        return [
            'no_show' => $this->prosesKandidat(
                fn (): iterable => $this->pendaftaranRepo->kandidatNoShow(),
                fn (PendaftaranUjian $pendaftaran): bool => $this->tandaiNoShow($pendaftaran),
            ),
            'pending_dibatalkan' => $this->prosesKandidat(
                fn (): iterable => $this->pendaftaranRepo->kandidatPendingLewatSlot(),
                fn (PendaftaranUjian $pendaftaran): bool => $this->batalkanPendingLewatSlot($pendaftaran),
            ),
        ];
    }

    /**
     * @param  callable(): iterable<int, PendaftaranUjian>  $ambilKandidat
     * @param  callable(PendaftaranUjian): bool  $proses
     */
    private function prosesKandidat(callable $ambilKandidat, callable $proses): int
    {
        $jumlah = 0;

        do {
            $kandidat = collect($ambilKandidat());

            if ($kandidat->isEmpty()) {
                break;
            }

            $berubah = 0;

            foreach ($kandidat as $pendaftaran) {
                if ($proses($pendaftaran)) {
                    $jumlah++;
                    $berubah++;
                }
            }

            if ($berubah === 0) {
                break;
            }
        } while (true);

        return $jumlah;
    }

    private function tandaiNoShow(PendaftaranUjian $kandidat): bool
    {
        return DB::transaction(function () use ($kandidat): bool {
            $pengguna = $this->penggunaRepo->temukanUntukUpdate($kandidat->pengguna_id);
            $slot = $this->slotRepo->temukanUntukUpdate($kandidat->slot_ujian_id);
            $pendaftaran = $this->pendaftaranRepo->temukanUntukUpdate($kandidat->id);

            if ($pendaftaran->status !== StatusPendaftaranUjian::APPROVED) {
                return false;
            }

            if ($this->sesiRepo->sesiUntukSlotDanPengguna($slot->id, $pengguna->id) !== null) {
                return false;
            }

            if (now()->lessThanOrEqualTo($this->batasMasuk($slot))) {
                return false;
            }

            $this->pendaftaranRepo->perbarui($pendaftaran, [
                'status' => StatusPendaftaranUjian::EXPIRED,
                'diproses_pada' => now(),
                'catatan_admin' => 'Tidak hadir pada slot ujian.',
            ]);

            activity()
                ->performedOn($pendaftaran)
                ->event('expired')
                ->withProperties([
                    'status' => StatusPendaftaranUjian::EXPIRED->value,
                    'alasan' => 'no_show',
                ])
                ->log('Pendaftaran ujian hangus karena tidak hadir');

            $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
                penggunaIds: [$pendaftaran->pengguna_id],
                tipe: TipeNotifikasi::PENDAFTARAN_HANGUS,
                judul: 'Pendaftaran ujian hangus',
                pesan: 'Pendaftaran ujian Anda hangus karena tidak hadir pada slot yang dijadwalkan.',
                url: route('ujian.pendaftaran.daftar', absolute: false),
                data: ['pendaftaran_id' => $pendaftaran->id],
            ));

            return true;
        });
    }

    private function batalkanPendingLewatSlot(PendaftaranUjian $kandidat): bool
    {
        return DB::transaction(function () use ($kandidat): bool {
            $pengguna = $this->penggunaRepo->temukanUntukUpdate($kandidat->pengguna_id);
            $slot = $this->slotRepo->temukanUntukUpdate($kandidat->slot_ujian_id);
            $pendaftaran = $this->pendaftaranRepo->temukanUntukUpdate($kandidat->id);

            if ($pendaftaran->status !== StatusPendaftaranUjian::PENDING) {
                return false;
            }

            if ($this->sesiRepo->sesiUntukSlotDanPengguna($slot->id, $pengguna->id) !== null) {
                return false;
            }

            if (now()->lessThanOrEqualTo($this->batasApproval($slot))) {
                return false;
            }

            $this->pendaftaranRepo->perbarui($pendaftaran, [
                'status' => StatusPendaftaranUjian::CANCELLED,
                'diproses_pada' => now(),
                'catatan_admin' => 'Slot ujian telah lewat sebelum pendaftaran diproses.',
            ]);

            activity()
                ->performedOn($pendaftaran)
                ->event('cancelled')
                ->withProperties([
                    'status' => StatusPendaftaranUjian::CANCELLED->value,
                    'alasan' => 'slot_lewat',
                ])
                ->log('Pendaftaran ujian dibatalkan karena slot telah lewat');

            $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
                penggunaIds: [$pendaftaran->pengguna_id],
                tipe: TipeNotifikasi::PENDAFTARAN_DIBATALKAN,
                judul: 'Pendaftaran ujian dibatalkan',
                pesan: 'Pendaftaran ujian Anda dibatalkan karena slot ujian telah lewat sebelum diproses.',
                url: route('ujian.pendaftaran.daftar', absolute: false),
                data: ['pendaftaran_id' => $pendaftaran->id],
            ));

            return true;
        });
    }

    private function batasMasuk(SlotUjian $slot): Carbon
    {
        return $this->waktuMulai($slot)
            ->addMinutes((int) $slot->toleransi_keterlambatan_menit + self::GRACE_MENIT);
    }

    private function batasApproval(SlotUjian $slot): Carbon
    {
        return $this->waktuMulai($slot)->addMinutes(self::GRACE_MENIT);
    }

    private function waktuMulai(SlotUjian $slot): Carbon
    {
        return $slot->tanggal->copy()
            ->setTimeFromTimeString(substr((string) $slot->waktu_mulai, 0, 8));
    }
}
