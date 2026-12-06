<?php

namespace App\Modules\Cms\Services;

use App\Models\VisiMisi;
use App\Modules\Cms\Repositories\Contracts\VisiMisiRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Mews\Purifier\Facades\Purifier;

class LayananVisiMisi
{
    public function __construct(
        private VisiMisiRepositoryInterface $visiMisiRepo,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function data(): ?array
    {
        $visiMisi = $this->visiMisiRepo->pertama();

        return $visiMisi === null ? null : $this->dataVisiMisi($visiMisi);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function dataAktif(): ?array
    {
        $visiMisi = $this->visiMisiRepo->pertama();

        if ($visiMisi === null || ! $visiMisi->aktif) {
            return null;
        }

        return $this->dataVisiMisi($visiMisi);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpanAtauPerbarui(array $data): VisiMisi
    {
        return DB::transaction(function () use ($data): VisiMisi {
            $data = $this->bersihkan($data);
            $visiMisi = $this->visiMisiRepo->pertama();

            if ($visiMisi === null) {
                $visiMisiBaru = $this->visiMisiRepo->simpan($data);
                $event = 'visi_misi_created';
                $changedFields = array_keys($data);
            } else {
                $visiMisiBaru = $this->visiMisiRepo->perbarui($visiMisi, $data);
                $event = 'visi_misi_updated';
                $changedFields = array_values(array_diff(
                    array_keys($visiMisi->getChanges()),
                    ['updated_at'],
                ));
            }

            activity()
                ->performedOn($visiMisiBaru)
                ->event($event)
                ->withProperties([
                    'id' => $visiMisiBaru->id,
                    'changed_fields' => $changedFields,
                ])
                ->log($event === 'visi_misi_created'
                    ? 'Konten Visi & Misi dibuat'
                    : 'Konten Visi & Misi diperbarui');

            return $visiMisiBaru;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function bersihkan(array $data): array
    {
        $data['visi'] = Purifier::clean((string) ($data['visi'] ?? ''));
        $data['misi'] = collect($data['misi'] ?? [])
            ->map(fn (mixed $misi): string => Purifier::clean((string) $misi))
            ->filter(fn (string $misi): bool => $misi !== '')
            ->values()
            ->all();

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function dataVisiMisi(VisiMisi $visiMisi): array
    {
        return [
            'id' => $visiMisi->id,
            'visi' => $visiMisi->visi,
            'misi' => collect($visiMisi->misi ?? [])
                ->filter(fn (mixed $misi): bool => is_string($misi))
                ->map(fn (string $misi): string => trim($misi))
                ->filter(fn (string $misi): bool => $misi !== '')
                ->values()
                ->all(),
            'aktif' => $visiMisi->aktif,
        ];
    }
}
