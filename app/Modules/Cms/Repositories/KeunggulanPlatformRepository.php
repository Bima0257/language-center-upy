<?php

namespace App\Modules\Cms\Repositories;

use App\Models\KeunggulanPlatform;
use App\Modules\Cms\Repositories\Contracts\CmsUrutanRepositoryInterface;
use App\Modules\Cms\Repositories\Contracts\KeunggulanPlatformRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class KeunggulanPlatformRepository implements KeunggulanPlatformRepositoryInterface
{
    private const KUNCI_URUTAN = 'keunggulan_platform';

    public function __construct(
        private CmsUrutanRepositoryInterface $cmsUrutanRepo,
    ) {}

    /**
     * @return Collection<int, KeunggulanPlatform>
     */
    public function semuaBerurutan(): Collection
    {
        return KeunggulanPlatform::query()
            ->orderBy('urutan')
            ->orderBy('created_at')
            ->get();
    }

    /**
     * @return Collection<int, KeunggulanPlatform>
     */
    public function semuaAktifBerurutan(): Collection
    {
        return KeunggulanPlatform::query()
            ->where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return SupportCollection<int, string>
     */
    public function semuaIdBerurutan(): SupportCollection
    {
        return KeunggulanPlatform::query()
            ->orderBy('urutan')
            ->orderBy('created_at')
            ->pluck('id')
            ->toBase();
    }

    public function urutanBerikutnya(): int
    {
        return $this->cmsUrutanRepo->nilaiBerikutnya(
            self::KUNCI_URUTAN,
            (int) (KeunggulanPlatform::query()->max('urutan') ?? 0),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): KeunggulanPlatform
    {
        return KeunggulanPlatform::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(KeunggulanPlatform $keunggulan, array $data): KeunggulanPlatform
    {
        $keunggulan->update($data);

        return $keunggulan->fresh();
    }

    public function hapus(KeunggulanPlatform $keunggulan): void
    {
        $keunggulan->delete();
    }

    /**
     * @param  array<int, string>  $idBerurutan
     */
    public function terapkanUrutan(array $idBerurutan): void
    {
        foreach ($idBerurutan as $index => $id) {
            KeunggulanPlatform::query()
                ->whereKey($id)
                ->update(['urutan' => $index + 1]);
        }
    }
}
