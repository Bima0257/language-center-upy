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
            $langkah = $this->langkahAlurTesRepo->simpan($data);

            activity()
                ->performedOn($langkah)
                ->event('langkah_alur_tes_created')
                ->withProperties([
                    'id' => $langkah->id,
                    'judul' => $langkah->judul,
                    'changed_fields' => array_keys($data),
                ])
                ->log('Langkah alur tes dibuat');

            return $langkah;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(LangkahAlurTes $langkah, array $data): LangkahAlurTes
    {
        return DB::transaction(function () use ($langkah, $data): LangkahAlurTes {
            $langkahBaru = $this->langkahAlurTesRepo->perbarui($langkah, $data);
            $changedFields = array_values(array_diff(
                array_keys($langkah->getChanges()),
                ['updated_at'],
            ));

            activity()
                ->performedOn($langkahBaru)
                ->event('langkah_alur_tes_updated')
                ->withProperties([
                    'id' => $langkahBaru->id,
                    'judul' => $langkahBaru->judul,
                    'changed_fields' => $changedFields,
                ])
                ->log('Langkah alur tes diperbarui');

            return $langkahBaru;
        });
    }

    public function hapus(LangkahAlurTes $langkah): void
    {
        DB::transaction(function () use ($langkah): void {
            $this->langkahAlurTesRepo->hapus($langkah);

            activity()
                ->performedOn($langkah)
                ->event('langkah_alur_tes_deleted')
                ->withProperties([
                    'id' => $langkah->id,
                    'judul' => $langkah->judul,
                ])
                ->log('Langkah alur tes dihapus');
        });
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

        DB::transaction(function () use ($idBerurutan): void {
            $this->langkahAlurTesRepo->terapkanUrutan($idBerurutan);

            activity()
                ->event('langkah_alur_tes_reordered')
                ->withProperties(['id_berurutan' => $idBerurutan])
                ->log('Urutan langkah alur tes diperbarui');
        });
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
