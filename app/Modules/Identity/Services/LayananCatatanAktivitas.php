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
    public function data(array $filters, bool $sertakanSuperadmin = false): array
    {
        $filters = $this->normalisasiFilter($filters);
        $perPage = (int) ($filters['per_page'] ?? 0);

        if (filled($filters['causer_id'] ?? null)) {
            return $this->dataDetailPengguna(
                $filters,
                $perPage > 0 ? $perPage : 25,
                $sertakanSuperadmin,
            );
        }

        return [
            'mode' => 'pengguna',
            'pengguna' => $this->aktivitasRepo->penggunaDenganAktivitas(
                $filters,
                $perPage > 0 ? $perPage : 10,
                $sertakanSuperadmin,
            ),
            'filters' => $filters,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dataDetailPengguna(array $filters, int $perPage, bool $sertakanSuperadmin): array
    {
        $pengguna = $this->aktivitasRepo->temukanPengguna($filters['causer_id']);

        if ($pengguna === null) {
            throw new PesanPenggunaException('Pengguna tidak ditemukan.');
        }

        if ($pengguna->hasRole('superadmin') && ! $sertakanSuperadmin) {
            return [
                'mode' => 'logs',
                'penggunaTerpilih' => null,
                'logs' => $this->aktivitasRepo->logAktivitas($filters, $perPage),
                'filters' => $filters,
                'opsiFilter' => $this->opsiFilter($sertakanSuperadmin),
            ];
        }

        return [
            'mode' => 'logs',
            'penggunaTerpilih' => [
                'id' => $pengguna->id,
                'name' => $pengguna->name,
                'email' => $pengguna->email,
            ],
            'logs' => $this->aktivitasRepo->logAktivitas($filters, $perPage, $sertakanSuperadmin),
            'filters' => $filters,
            'opsiFilter' => $this->opsiFilter($sertakanSuperadmin),
        ];
    }

    /**
     * @return array{event: array<int, string>, subject_type: array<int, string>}
     */
    private function opsiFilter(bool $sertakanSuperadmin): array
    {
        return [
            'event' => $this->aktivitasRepo->daftarEvent($sertakanSuperadmin),
            'subject_type' => $this->aktivitasRepo->daftarSubjectType($sertakanSuperadmin),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalisasiFilter(array $filters): array
    {
        return [
            'q' => $filters['q'] ?? $filters['search'] ?? null,
            'event' => $filters['f_event'] ?? $filters['event'] ?? null,
            'subject_type' => $filters['f_subject_type'] ?? $filters['subject_type'] ?? null,
            'causer_id' => $filters['causer_id'] ?? null,
            'tanggal_mulai' => $filters['f_tanggal_mulai'] ?? $filters['tanggal_mulai'] ?? null,
            'tanggal_selesai' => $filters['f_tanggal_selesai'] ?? $filters['tanggal_selesai'] ?? null,
            'per_page' => $filters['per_page'] ?? null,
            'sort' => $filters['sort'] ?? null,
            'dir' => $filters['dir'] ?? null,
        ];
    }
}
