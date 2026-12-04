<?php

namespace App\Modules\Cms\Repositories;

use App\Models\LangkahAlurTes;
use App\Modules\Cms\Repositories\Contracts\LangkahAlurTesRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class LangkahAlurTesRepository implements LangkahAlurTesRepositoryInterface
{
    /**
     * @return Collection<int, LangkahAlurTes>
     */
    public function semuaBerurutan(): Collection
    {
        return LangkahAlurTes::query()
            ->orderBy('urutan')
            ->orderBy('created_at')
            ->get();
    }

    /**
     * @return Collection<int, LangkahAlurTes>
     */
    public function semuaAktifBerurutan(): Collection
    {
        return LangkahAlurTes::query()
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
        return LangkahAlurTes::query()
            ->orderBy('urutan')
            ->orderBy('created_at')
            ->pluck('id')
            ->toBase();
    }

    public function urutanBerikutnya(): int
    {
        return (int) (LangkahAlurTes::query()->max('urutan') ?? 0) + 1;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): LangkahAlurTes
    {
        return LangkahAlurTes::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(LangkahAlurTes $langkah, array $data): LangkahAlurTes
    {
        $langkah->update($data);

        return $langkah->fresh();
    }

    public function hapus(LangkahAlurTes $langkah): void
    {
        $langkah->delete();
    }

    /**
     * @param  array<int, string>  $idBerurutan
     */
    public function terapkanUrutan(array $idBerurutan): void
    {
        foreach ($idBerurutan as $index => $id) {
            LangkahAlurTes::query()
                ->whereKey($id)
                ->update(['urutan' => $index + 1]);
        }
    }
}
