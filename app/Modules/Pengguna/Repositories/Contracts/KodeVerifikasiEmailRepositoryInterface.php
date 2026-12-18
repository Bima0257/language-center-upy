<?php

namespace App\Modules\Pengguna\Repositories\Contracts;

use App\Models\KodeVerifikasiEmail;
use App\Models\Pengguna;
use Illuminate\Support\Carbon;

interface KodeVerifikasiEmailRepositoryInterface
{
    public function temukanUntukPengguna(string $penggunaId): ?KodeVerifikasiEmail;

    public function perbaruiAtauBuat(
        Pengguna $pengguna,
        string $kodeHash,
        Carbon $kedaluwarsaPada,
    ): KodeVerifikasiEmail;

    public function perbaruiPercobaan(KodeVerifikasiEmail $kodeVerifikasiEmail, int $percobaan): void;

    public function hapusUntukPengguna(string $penggunaId): void;
}
