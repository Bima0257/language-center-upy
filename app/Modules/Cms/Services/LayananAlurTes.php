<?php

namespace App\Modules\Cms\Services;

use App\Models\LangkahAlurTes;
use App\Modules\Cms\Repositories\Contracts\LangkahAlurTesRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LayananAlurTes
{
    public function __construct(
        private LangkahAlurTesRepositoryInterface $langkahAlurTesRepo,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function dataDaftar(): array
    {
        return $this->langkahAlurTesRepo->semuaBerurutan()
            ->map(fn (LangkahAlurTes $langkah): array => $this->dataLangkah($langkah))
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function dataAktif(): array
    {
        return $this->langkahAlurTesRepo->semuaAktifBerurutan()
            ->map(fn (LangkahAlurTes $langkah): array => $this->dataLangkah($langkah))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): LangkahAlurTes
    {
        return DB::transaction(function () use ($data): LangkahAlurTes {
            $data['urutan'] = $this->langkahAlurTesRepo->urutanBerikutnya();

            return $this->langkahAlurTesRepo->simpan($data);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(LangkahAlurTes $langkah, array $data): LangkahAlurTes
    {
        return $this->langkahAlurTesRepo->perbarui($langkah, $data);
    }

    public function hapus(LangkahAlurTes $langkah): void
    {
        $this->langkahAlurTesRepo->hapus($langkah);
    }

    /**
     * @param  array<int, string>  $idBerurutan
     */
    public function urutkan(array $idBerurutan): void
    {
        $idTersedia = $this->langkahAlurTesRepo->semuaIdBerurutan()->all();

        if (
            count($idBerurutan) !== count($idTersedia)
            || array_diff($idTersedia, $idBerurutan) !== []
        ) {
            throw ValidationException::withMessages([
                'langkah' => 'Daftar langkah tidak lengkap atau tidak sesuai.',
            ]);
        }

        DB::transaction(fn () => $this->langkahAlurTesRepo->terapkanUrutan($idBerurutan));
    }

    /**
     * @return array<string, mixed>
     */
    private function dataLangkah(LangkahAlurTes $langkah): array
    {
        return [
            'id' => $langkah->id,
            'judul' => $langkah->judul,
            'deskripsi' => $langkah->deskripsi,
            'urutan' => $langkah->urutan,
            'aktif' => $langkah->aktif,
        ];
    }
}
