<?php

namespace App\Modules\DataInduk\Repositories\Contracts;

use App\Models\Sertifikat;
use Illuminate\Pagination\LengthAwarePaginator;

interface SertifikatRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filter
     */
    public function paginateDenganFilter(array $filter = [], int $perPage = 10): LengthAwarePaginator;

    public function paginateUntukPengguna(string $penggunaId, int $perPage = 12): LengthAwarePaginator;

    public function temukanDenganRelasi(string $id): ?Sertifikat;

    public function temukanDenganToken(string $token): ?Sertifikat;

    public function temukanDenganNomor(string $nomor): ?Sertifikat;

    public function temukanUntukSesi(string $sesiUjianId): ?Sertifikat;

    public function hitungUntukPengguna(string $penggunaId): int;

    public function hitungDiterbitkanBulanIni(): int;

    /**
     * @return array<string, int>
     */
    public function jumlahPerProgramTes(): array;

    public function create(array $data): Sertifikat;

    public function update(Sertifikat $sertifikat, array $data): Sertifikat;

    public function delete(Sertifikat $sertifikat): void;
}
