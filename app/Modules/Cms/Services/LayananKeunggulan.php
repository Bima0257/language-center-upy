<?php

namespace App\Modules\Cms\Services;

use App\Models\KeunggulanPlatform;
use App\Modules\Cms\Repositories\Contracts\KeunggulanPlatformRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LayananKeunggulan
{
    public function __construct(
        private KeunggulanPlatformRepositoryInterface $keunggulanRepo,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function dataDaftar(): array
    {
        return $this->keunggulanRepo->semuaBerurutan()
            ->map(fn (KeunggulanPlatform $keunggulan): array => $this->dataKeunggulan($keunggulan))
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function dataAktif(): array
    {
        return $this->keunggulanRepo->semuaAktifBerurutan()
            ->map(fn (KeunggulanPlatform $keunggulan): array => $this->dataKeunggulan($keunggulan))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): KeunggulanPlatform
    {
        return DB::transaction(function () use ($data): KeunggulanPlatform {
            $data['urutan'] = $this->keunggulanRepo->urutanBerikutnya();
            $keunggulan = $this->keunggulanRepo->simpan($data);

            activity()
                ->performedOn($keunggulan)
                ->event('keunggulan_created')
                ->withProperties([
                    'id' => $keunggulan->id,
                    'judul' => $keunggulan->judul,
                    'changed_fields' => array_keys($data),
                ])
                ->log('Keunggulan platform dibuat');

            return $keunggulan;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(KeunggulanPlatform $keunggulan, array $data): KeunggulanPlatform
    {
        return DB::transaction(function () use ($keunggulan, $data): KeunggulanPlatform {
            $keunggulanBaru = $this->keunggulanRepo->perbarui($keunggulan, $data);
            $changedFields = array_values(array_diff(
                array_keys($keunggulan->getChanges()),
                ['updated_at'],
            ));

            activity()
                ->performedOn($keunggulanBaru)
                ->event('keunggulan_updated')
                ->withProperties([
                    'id' => $keunggulanBaru->id,
                    'judul' => $keunggulanBaru->judul,
                    'changed_fields' => $changedFields,
                ])
                ->log('Keunggulan platform diperbarui');

            return $keunggulanBaru;
        });
    }

    public function hapus(KeunggulanPlatform $keunggulan): void
    {
        DB::transaction(function () use ($keunggulan): void {
            $this->keunggulanRepo->hapus($keunggulan);

            activity()
                ->performedOn($keunggulan)
                ->event('keunggulan_deleted')
                ->withProperties([
                    'id' => $keunggulan->id,
                    'judul' => $keunggulan->judul,
                ])
                ->log('Keunggulan platform dihapus');
        });
    }

    /**
     * @param  array<int, string>  $idBerurutan
     */
    public function urutkan(array $idBerurutan): void
    {
        $idTersedia = $this->keunggulanRepo->semuaIdBerurutan()->all();

        if (
            count($idBerurutan) !== count($idTersedia)
            || array_diff($idTersedia, $idBerurutan) !== []
        ) {
            throw ValidationException::withMessages([
                'keunggulan' => 'Daftar keunggulan tidak lengkap atau tidak sesuai.',
            ]);
        }

        DB::transaction(function () use ($idBerurutan): void {
            $this->keunggulanRepo->terapkanUrutan($idBerurutan);

            activity()
                ->event('keunggulan_reordered')
                ->withProperties(['id_berurutan' => $idBerurutan])
                ->log('Urutan keunggulan platform diperbarui');
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function dataKeunggulan(KeunggulanPlatform $keunggulan): array
    {
        return [
            'id' => $keunggulan->id,
            'judul' => $keunggulan->judul,
            'deskripsi' => $keunggulan->deskripsi,
            'ikon' => $keunggulan->ikon,
            'urutan' => $keunggulan->urutan,
            'aktif' => $keunggulan->aktif,
        ];
    }
}
