<?php

namespace App\Modules\Identity\Services;

use App\Exceptions\PesanPenggunaException;
use App\Modules\Identity\Repositories\Contracts\AktivitasRepositoryInterface;

class LayananCatatanAktivitas
{
    public function __construct(
        private AktivitasRepositoryInterface $aktivitasRepo,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function data(array $filters): array
    {
        $filters = $this->normalisasiFilter($filters);
        $perPage = (int) ($filters['per_page'] ?? 0);

        if (filled($filters['causer_id'] ?? null)) {
            return $this->dataDetailPengguna($filters, $perPage > 0 ? $perPage : 25);
        }

        return [
            'mode' => 'pengguna',
            'pengguna' => $this->aktivitasRepo->penggunaDenganAktivitas(
                $filters,
                $perPage > 0 ? $perPage : 10,
            ),
            'filters' => $filters,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dataDetailPengguna(array $filters, int $perPage): array
    {
        $pengguna = $this->aktivitasRepo->temukanPengguna($filters['causer_id']);

        if ($pengguna === null) {
            throw new PesanPenggunaException('Pengguna tidak ditemukan.');
        }

        return [
            'mode' => 'logs',
            'penggunaTerpilih' => $pengguna,
            'logs' => $this->aktivitasRepo->logAktivitas($filters, $perPage),
            'filters' => $filters,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalisasiFilter(array $filters): array
    {
        return [
            'q' => $filters['q'] ?? $filters['search'] ?? null,
            'event' => $filters['event'] ?? null,
            'subject_type' => $filters['subject_type'] ?? null,
            'causer_id' => $filters['causer_id'] ?? null,
            'tanggal_mulai' => $filters['tanggal_mulai'] ?? null,
            'tanggal_selesai' => $filters['tanggal_selesai'] ?? null,
            'per_page' => $filters['per_page'] ?? null,
            'sort' => $filters['sort'] ?? null,
            'dir' => $filters['dir'] ?? null,
        ];
    }
}
