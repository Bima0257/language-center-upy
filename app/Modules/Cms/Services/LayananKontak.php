<?php

namespace App\Modules\Cms\Services;

use App\Models\Kontak;
use App\Modules\Cms\Repositories\Contracts\KontakRepositoryInterface;
use Illuminate\Support\Facades\DB;

class LayananKontak
{
    public function __construct(
        private KontakRepositoryInterface $kontakRepo,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function data(): ?array
    {
        $kontak = $this->kontakRepo->pertama();

        return $kontak === null ? null : $this->dataKontak($kontak);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function dataAktif(): ?array
    {
        $kontak = $this->kontakRepo->pertama();

        if ($kontak === null || ! $kontak->aktif) {
            return null;
        }

        return $this->dataKontak($kontak);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpanAtauPerbarui(array $data): Kontak
    {
        return DB::transaction(function () use ($data): Kontak {
            $kontak = $this->kontakRepo->pertama();

            if ($kontak === null) {
                return $this->kontakRepo->simpan($data);
            }

            return $this->kontakRepo->perbarui($kontak, $data);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function dataKontak(Kontak $kontak): array
    {
        return [
            'id' => $kontak->id,
            'alamat' => $kontak->alamat,
            'telepon' => $kontak->telepon,
            'email' => $kontak->email,
            'jam_operasional' => $kontak->jam_operasional,
            'maps_url' => $kontak->maps_url,
            'maps_embed_url' => $kontak->maps_embed_url,
            'sosial_media' => collect($kontak->sosial_media ?? [])
                ->filter(fn (mixed $item): bool => is_array($item))
                ->map(fn (array $item): array => [
                    'platform' => trim((string) ($item['platform'] ?? '')),
                    'url' => trim((string) ($item['url'] ?? '')),
                ])
                ->filter(fn (array $item): bool => $item['platform'] !== '' && $item['url'] !== '')
                ->values()
                ->all(),
            'aktif' => $kontak->aktif,
        ];
    }
}
