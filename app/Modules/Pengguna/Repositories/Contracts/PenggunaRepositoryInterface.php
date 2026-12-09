<?php

namespace App\Modules\Pengguna\Repositories\Contracts;

use App\Models\Pengguna;
use App\Models\ProfilPeserta;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface PenggunaRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateDaftar(array $filters): LengthAwarePaginator;

    /**
     * @return array<int, string>
     */
    public function daftarNamaRole(): array;

    /**
     * @return Collection<int, Pengguna>
     */
    public function penggunaDenganPermission(string $permission): Collection;

    public function count(): int;

    public function countAktif(): int;

    public function findOrFail(string $id): Pengguna;

    public function muatProfilLengkap(Pengguna $pengguna): Pengguna;

    public function temukanUntukUpdate(string $id): Pengguna;

    public function memilikiProfilDenganProgramStudi(string $programStudiId): bool;

    public function memilikiPenggunaDenganProgramStudi(string $programStudiId): bool;

    public function temukanDenganGoogleId(string $googleId): ?Pengguna;

    public function temukanDenganEmail(string $email): ?Pengguna;

    public function create(array $data): Pengguna;

    public function buatProfilPeserta(Pengguna $pengguna, array $data): ProfilPeserta;

    public function perbaruiProfilPeserta(Pengguna $pengguna, array $data): ProfilPeserta;

    public function sinkronkanProgramStudi(Pengguna $pengguna, ?string $programStudiId): void;

    public function kunciIdentitas(Pengguna $pengguna): void;

    public function update(Pengguna $pengguna, array $data): Pengguna;
}
