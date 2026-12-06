<?php

namespace App\Modules\Cms\Repositories;

use App\Models\SlideHero;
use App\Modules\Cms\Repositories\Contracts\CmsUrutanRepositoryInterface;
use App\Modules\Cms\Repositories\Contracts\SlideHeroRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class SlideHeroRepository implements SlideHeroRepositoryInterface
{
    private const KUNCI_URUTAN = 'slide_hero';

    public function __construct(
        private CmsUrutanRepositoryInterface $cmsUrutanRepo,
    ) {}

    /**
     * @return Collection<int, SlideHero>
     */
    public function semuaBerurutan(): Collection
    {
        return SlideHero::query()
            ->orderBy('urutan')
            ->orderBy('created_at')
            ->get();
    }

    /**
     * @return Collection<int, SlideHero>
     */
    public function semuaAktifBerurutan(): Collection
    {
        return SlideHero::query()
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
        return SlideHero::query()
            ->orderBy('urutan')
            ->orderBy('created_at')
            ->pluck('id')
            ->toBase();
    }

    public function urutanBerikutnya(): int
    {
        return $this->cmsUrutanRepo->nilaiBerikutnya(
            self::KUNCI_URUTAN,
            (int) (SlideHero::query()->max('urutan') ?? 0),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): SlideHero
    {
        return SlideHero::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(SlideHero $slide, array $data): SlideHero
    {
        $slide->update($data);

        return $slide->fresh();
    }

    public function hapus(SlideHero $slide): void
    {
        $slide->delete();
    }

    /**
     * @param  array<int, string>  $idBerurutan
     */
    public function terapkanUrutan(array $idBerurutan): void
    {
        foreach ($idBerurutan as $index => $id) {
            SlideHero::query()
                ->whereKey($id)
                ->update(['urutan' => $index + 1]);
        }
    }
}
