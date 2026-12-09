<?php

namespace App\Modules\Notifikasi\Actions;

use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;
use App\Modules\Notifikasi\Repositories\Contracts\NotifikasiRepositoryInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class KirimNotifikasi
{
    public function __construct(
        private NotifikasiRepositoryInterface $notifikasiRepo,
    ) {}

    public function execute(DataNotifikasiBaru $data): void
    {
        $penggunaIds = array_values(array_unique(array_filter(
            $data->penggunaIds,
            fn (mixed $penggunaId): bool => filled($penggunaId),
        )));

        if ($penggunaIds === []) {
            return;
        }

        $sekarang = now();
        $baris = [];

        foreach ($penggunaIds as $penggunaId) {
            $baris[] = [
                'id' => (string) Str::uuid(),
                'pengguna_id' => $penggunaId,
                'tipe' => $data->tipe->value,
                'judul' => $data->judul,
                'pesan' => $data->pesan,
                'url' => $data->url,
                'data' => $data->data === []
                    ? null
                    : json_encode($data->data, JSON_THROW_ON_ERROR),
                'kunci' => $data->kunci,
                'dibaca_pada' => null,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ];
        }

        try {
            $this->notifikasiRepo->buatBanyak($baris);
        } catch (\Throwable $exception) {
            Log::error('Gagal menyimpan notifikasi.', [
                'tipe' => $data->tipe->value,
                'jumlah_penerima' => count($penggunaIds),
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
