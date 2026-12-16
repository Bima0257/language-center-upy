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
        $this->executeBanyak([$data]);
    }

    /**
     * @param  array<int, DataNotifikasiBaru>  $daftarData
     */
    public function executeBanyak(array $daftarData): int
    {
        $sekarang = now();
        $baris = [];

        foreach ($daftarData as $data) {
            $penggunaIds = array_values(array_unique(array_filter(
                $data->penggunaIds,
                fn (mixed $penggunaId): bool => filled($penggunaId),
            )));

            if ($penggunaIds === []) {
                continue;
            }

            try {
                $dataJson = $data->data === []
                    ? null
                    : json_encode($data->data, JSON_THROW_ON_ERROR);
            } catch (\JsonException $exception) {
                Log::warning('Data notifikasi tidak dapat di-encode.', [
                    'tipe' => $data->tipe->value,
                    'error' => $exception->getMessage(),
                ]);

                continue;
            }

            foreach ($penggunaIds as $penggunaId) {
                $baris[] = [
                    'id' => (string) Str::uuid(),
                    'pengguna_id' => $penggunaId,
                    'tipe' => $data->tipe->value,
                    'judul' => $data->judul,
                    'pesan' => $data->pesan,
                    'url' => $data->url,
                    'data' => $dataJson,
                    'kunci' => $data->kunci,
                    'dibaca_pada' => null,
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ];
            }
        }

        if ($baris === []) {
            return 0;
        }

        try {
            return $this->notifikasiRepo->buatBanyak($baris);
        } catch (\Throwable $exception) {
            Log::error('Gagal menyimpan notifikasi.', [
                'jumlah_baris' => count($baris),
                'error' => $exception->getMessage(),
            ]);

            return 0;
        }
    }
}
