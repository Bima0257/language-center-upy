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

            return $this->keunggulanRepo->simpan($data);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(KeunggulanPlatform $keunggulan, array $data): KeunggulanPlatform
    {
        return $this->keunggulanRepo->perbarui($keunggulan, $data);
    }

    public function hapus(KeunggulanPlatform $keunggulan): void
    {
        $this->keunggulanRepo->hapus($keunggulan);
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

        DB::transaction(fn () => $this->keunggulanRepo->terapkanUrutan($idBerurutan));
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
