<?php

namespace App\Modules\Pengguna\Repositories;

use App\Models\KodeVerifikasiEmail;
use App\Models\Pengguna;
use App\Modules\Pengguna\Repositories\Contracts\KodeVerifikasiEmailRepositoryInterface;
use Illuminate\Support\Carbon;

class KodeVerifikasiEmailRepository implements KodeVerifikasiEmailRepositoryInterface
{
    public function temukanUntukPengguna(string $penggunaId): ?KodeVerifikasiEmail
    {
        return KodeVerifikasiEmail::query()
            ->where('pengguna_id', $penggunaId)
            ->first();
    }

    public function perbaruiAtauBuat(
        Pengguna $pengguna,
        string $kodeHash,
        Carbon $kedaluwarsaPada,
    ): KodeVerifikasiEmail {
        return KodeVerifikasiEmail::query()->updateOrCreate(
            ['pengguna_id' => $pengguna->id],
            [
                'kode_hash' => $kodeHash,
                'kedaluwarsa_pada' => $kedaluwarsaPada,
                'percobaan' => 0,
            ],
        );
    }

    public function perbaruiPercobaan(KodeVerifikasiEmail $kodeVerifikasiEmail, int $percobaan): void
    {
        $kodeVerifikasiEmail->update(['percobaan' => $percobaan]);
    }

    public function hapusUntukPengguna(string $penggunaId): void
    {
        KodeVerifikasiEmail::query()
            ->where('pengguna_id', $penggunaId)
            ->delete();
    }
}
