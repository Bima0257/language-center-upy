<?php

namespace App\Modules\Keamanan\Actions;

use App\Enums\TipeNotifikasi;
use App\Models\SesiUjian;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\Notifikasi\Actions\KirimNotifikasi;
use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;

class KirimNotifikasiPelanggaran
{
    public function __construct(
        private IdentityContract $identity,
        private KirimNotifikasi $kirimNotifikasi,
    ) {}

    public function execute(
        SesiUjian $sesi,
        int $jumlahPelanggaran,
        int $batasPelanggaran,
    ): void {
        if ($sesi->slot_ujian_id === null) {
            return;
        }

        $sesi->loadMissing([
            'pengguna:id,name',
            'ujian:id,judul',
            'slotUjian.periodeUjian.ujian:id,judul',
        ]);

        $penggunaIds = $this->identity
            ->penggunaDenganPermission('pengawas.sesi.detail')
            ->pluck('id')
            ->map(fn (mixed $id): string => (string) $id)
            ->reject(fn (string $id): bool => $id === $sesi->pengguna_id)
            ->values()
            ->all();

        if ($penggunaIds === []) {
            return;
        }

        $namaPeserta = (string) (data_get($sesi, 'pengguna.name') ?? 'Peserta');
        $judulUjian = (string) (
            data_get($sesi, 'ujian.judul')
            ?? data_get($sesi, 'slotUjian.periodeUjian.ujian.judul')
            ?? 'Ujian'
        );

        $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
            penggunaIds: $penggunaIds,
            tipe: TipeNotifikasi::PELANGGARAN_MELEBIHI_BATAS,
            judul: 'Pelanggaran melebihi batas',
            pesan: "Sesi {$namaPeserta} pada {$judulUjian} mencapai {$jumlahPelanggaran} strike "
                ."(batas {$batasPelanggaran}). Tinjau sesi dan putuskan apakah dihentikan.",
            url: route('pengawas.sesi.detail', $sesi->id, false),
            data: [
                'sesi_ujian_id' => $sesi->id,
                'jumlah_pelanggaran' => $jumlahPelanggaran,
                'batas_pelanggaran' => $batasPelanggaran,
            ],
            kunci: "pelanggaran-melebihi-batas:{$sesi->id}",
        ));
    }
}
