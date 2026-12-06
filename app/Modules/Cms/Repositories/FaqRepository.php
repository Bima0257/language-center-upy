<?php

namespace App\Modules\Cms\Repositories;

use App\Models\Faq;
use App\Modules\Cms\Repositories\Contracts\CmsUrutanRepositoryInterface;
use App\Modules\Cms\Repositories\Contracts\FaqRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class FaqRepository implements FaqRepositoryInterface
{
    private const KUNCI_URUTAN = 'faq';

    public function __construct(
        private CmsUrutanRepositoryInterface $cmsUrutanRepo,
    ) {}

    /**
     * @return Collection<int, Faq>
     */
    public function semuaBerurutan(): Collection
    {
        return Faq::query()
            ->orderBy('urutan')
            ->orderBy('created_at')
            ->get();
    }

    /**
     * @return Collection<int, Faq>
     */
    public function semuaAktifBerurutan(): Collection
    {
        return Faq::query()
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
        return Faq::query()
            ->orderBy('urutan')
            ->orderBy('created_at')
            ->pluck('id')
            ->toBase();
    }

    public function urutanBerikutnya(): int
    {
        return $this->cmsUrutanRepo->nilaiBerikutnya(
            self::KUNCI_URUTAN,
            (int) (Faq::query()->max('urutan') ?? 0),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): Faq
    {
        return Faq::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(Faq $faq, array $data): Faq
    {
        $faq->update($data);

        return $faq->fresh();
    }

    public function hapus(Faq $faq): void
    {
        $faq->delete();
    }

    /**
     * @param  array<int, string>  $idBerurutan
     */
    public function terapkanUrutan(array $idBerurutan): void
    {
        foreach ($idBerurutan as $index => $id) {
            Faq::query()
                ->whereKey($id)
                ->update(['urutan' => $index + 1]);
        }
    }
}
