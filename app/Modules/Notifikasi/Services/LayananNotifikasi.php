<?php

namespace App\Modules\Notifikasi\Services;

use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Modules\Notifikasi\Repositories\Contracts\NotifikasiRepositoryInterface;

class LayananNotifikasi
{
    public function __construct(
        private NotifikasiRepositoryInterface $notifikasiRepo,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function ringkasan(Pengguna $pengguna): array
    {
        return [
            'jumlah_belum_dibaca' => $this->notifikasiRepo->jumlahBelumDibaca($pengguna->id),
            'terbaru' => $this->notifikasiRepo
                ->ringkasanUntukPengguna($pengguna->id)
                ->map(fn (Notifikasi $notifikasi): array => $this->petakan($notifikasi))
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function daftar(Pengguna $pengguna, array $filters): array
    {
        $status = $filters['status'] ?? 'semua';

        return [
            'notifikasi' => $this->notifikasiRepo
                ->paginateUntukPengguna($pengguna->id, $status)
                ->through(fn (Notifikasi $notifikasi): array => $this->petakan($notifikasi)),
            'filters' => [
                'status' => $status,
            ],
            'jumlahBelumDibaca' => $this->notifikasiRepo->jumlahBelumDibaca($pengguna->id),
        ];
    }

    public function tandaiDibaca(Pengguna $pengguna, string $notifikasiId): bool
    {
        $notifikasi = $this->notifikasiRepo->temukanMilikPengguna($notifikasiId, $pengguna->id);

        if ($notifikasi === null) {
            return false;
        }

        $this->notifikasiRepo->tandaiDibaca($notifikasi);

        return true;
    }

    public function tandaiSemuaDibaca(Pengguna $pengguna): int
    {
        return $this->notifikasiRepo->tandaiSemuaDibaca($pengguna->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function petakan(Notifikasi $notifikasi): array
    {
        return [
            'id' => $notifikasi->id,
            'tipe' => $notifikasi->tipe->value,
            'tipe_label' => $notifikasi->tipe->label(),
            'judul' => $notifikasi->judul,
            'pesan' => $notifikasi->pesan,
            'url' => $this->urlRelatif($notifikasi->url),
            'dibaca' => $notifikasi->dibaca_pada !== null,
            'dibaca_pada' => $notifikasi->dibaca_pada?->toIso8601String(),
            'created_at' => $notifikasi->created_at?->toIso8601String(),
        ];
    }

    private function urlRelatif(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '//')) {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return $url;
        }

        $bagian = parse_url($url);

        if ($bagian === false) {
            return null;
        }

        $skema = strtolower((string) ($bagian['scheme'] ?? ''));

        if ($skema !== '' && ! in_array($skema, ['http', 'https'], true)) {
            return null;
        }

        $path = (string) ($bagian['path'] ?? '');

        if ($path === '') {
            return null;
        }

        if (! str_starts_with($path, '/')) {
            $path = '/'.$path;
        }

        $query = isset($bagian['query']) && $bagian['query'] !== ''
            ? '?'.$bagian['query']
            : '';
        $fragment = isset($bagian['fragment']) && $bagian['fragment'] !== ''
            ? '#'.$bagian['fragment']
            : '';

        return $path.$query.$fragment;
    }
}
