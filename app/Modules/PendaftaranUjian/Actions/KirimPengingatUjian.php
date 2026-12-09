<?php

namespace App\Modules\PendaftaranUjian\Actions;

use App\Enums\TipeNotifikasi;
use App\Modules\Notifikasi\Actions\KirimNotifikasi;
use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;
use App\Modules\PendaftaranUjian\Repositories\Contracts\PendaftaranUjianRepositoryInterface;

class KirimPengingatUjian
{
    public function __construct(
        private PendaftaranUjianRepositoryInterface $pendaftaranRepo,
        private KirimNotifikasi $kirimNotifikasi,
    ) {}

    public function execute(string $tanggal): int
    {
        $pendaftaran = $this->pendaftaranRepo->pendaftaranUntukPengingat($tanggal);
        $jumlah = 0;

        foreach ($pendaftaran as $item) {
            $slot = $item->slotUjian;
            $ujian = $slot->periodeUjian->ujian;
            $waktu = substr((string) $slot->waktu_mulai, 0, 5);

            $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
                penggunaIds: [$item->pengguna_id],
                tipe: TipeNotifikasi::PENGINGAT_UJIAN,
                judul: 'Pengingat ujian besok',
                pesan: "Ujian {$ujian->judul} dijadwalkan besok pukul {$waktu} WIB. Pastikan Anda hadir tepat waktu.",
                url: route('ujian.resmi'),
                data: [
                    'pendaftaran_id' => $item->id,
                    'slot_ujian_id' => $slot->id,
                ],
                kunci: "pengingat:{$item->id}:h1",
            ));

            $jumlah++;
        }

        return $jumlah;
    }
}
