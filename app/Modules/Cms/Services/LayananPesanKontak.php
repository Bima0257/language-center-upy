<?php

namespace App\Modules\Cms\Services;

use App\Enums\TipeNotifikasi;
use App\Models\PesanKontak;
use App\Modules\Cms\Repositories\Contracts\PesanKontakRepositoryInterface;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\Notifikasi\Actions\KirimNotifikasi;
use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LayananPesanKontak
{
    public function __construct(
        private PesanKontakRepositoryInterface $pesanKontakRepo,
        private IdentityContract $identity,
        private KirimNotifikasi $kirimNotifikasi,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function dataDaftar(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->pesanKontakRepo->paginate($filters, $perPage)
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
        $pesanKontak = DB::transaction(function () use ($data, $ipAddress, $userAgent): PesanKontak {
            $pesanKontak = $this->pesanKontakRepo->simpan([
                'nama' => $data['nama'],
                'email' => $data['email'],
                'subjek' => $data['subjek'],
                'pesan' => $data['pesan'],
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent === null ? null : Str::limit($userAgent, 500, ''),
            ]);

            activity()
                ->performedOn($pesanKontak)
                ->event('pesan_kontak_created')
                ->withProperties([
                    'pesan_kontak_id' => $pesanKontak->id,
                    'subjek' => $pesanKontak->subjek->value,
                ])
                ->log('Pesan kontak diterima');

            return $pesanKontak;
        });

        Log::info('Pesan kontak diterima.', [
            'pesan_kontak_id' => $pesanKontak->id,
            'subjek' => $pesanKontak->subjek->value,
        ]);

        $adminIds = $this->identity
            ->penggunaDenganPermission('admin.cms.pesan-kontak.daftar')
            ->pluck('id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all();

        $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
            penggunaIds: $adminIds,
            tipe: TipeNotifikasi::PESAN_KONTAK_BARU,
            judul: 'Pesan kontak baru',
            pesan: Str::limit(strip_tags($pesanKontak->nama), 100)." mengirim pesan: {$pesanKontak->subjek->label()}.",
            url: route('admin.cms.pesan-kontak.daftar', absolute: false),
            data: ['pesan_kontak_id' => $pesanKontak->id],
            kunci: "pesan-kontak:{$pesanKontak->id}",
        ));

        return $pesanKontak;
    }

    public function tandaiDibaca(PesanKontak $pesanKontak): void
    {
        if ($pesanKontak->dibaca_pada !== null) {
            return;
        }

        DB::transaction(function () use ($pesanKontak): void {
            $this->pesanKontakRepo->tandaiDibaca($pesanKontak);

            activity()
                ->performedOn($pesanKontak)
                ->event('pesan_kontak_read')
                ->withProperties([
                    'pesan_kontak_id' => $pesanKontak->id,
                    'subjek' => $pesanKontak->subjek->value,
                ])
                ->log('Pesan kontak ditandai sudah dibaca');
        });
    }
}
