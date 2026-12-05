<?php

namespace App\Modules\Cms\Services;

use App\Models\PesanKontak;
use App\Modules\Cms\Repositories\Contracts\PesanKontakRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LayananPesanKontak
{
    public function __construct(
        private PesanKontakRepositoryInterface $pesanKontakRepo,
    ) {}

    public function dataDaftar(int $perPage = 15): LengthAwarePaginator
    {
        return $this->pesanKontakRepo->paginate($perPage)
            ->through(fn (PesanKontak $pesanKontak): array => [
                'id' => $pesanKontak->id,
                'nama' => $pesanKontak->nama,
                'email' => $pesanKontak->email,
                'subjek' => $pesanKontak->subjek->value,
                'subjek_label' => $pesanKontak->subjek->label(),
                'pesan' => $pesanKontak->pesan,
                'dibaca_pada' => $pesanKontak->dibaca_pada?->toIso8601String(),
                'created_at' => $pesanKontak->created_at?->toIso8601String(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data, ?string $ipAddress, ?string $userAgent): PesanKontak
    {
        $pesanKontak = $this->pesanKontakRepo->simpan([
            'nama' => $data['nama'],
            'email' => $data['email'],
            'subjek' => $data['subjek'],
            'pesan' => $data['pesan'],
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent === null ? null : Str::limit($userAgent, 500, ''),
        ]);

        Log::info('Pesan kontak diterima.', [
            'pesan_kontak_id' => $pesanKontak->id,
            'subjek' => $pesanKontak->subjek->value,
        ]);

        return $pesanKontak;
    }

    public function tandaiDibaca(PesanKontak $pesanKontak): void
    {
        if ($pesanKontak->dibaca_pada !== null) {
            return;
        }

        $this->pesanKontakRepo->tandaiDibaca($pesanKontak);
    }
}
