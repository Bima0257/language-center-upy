<?php

namespace App\Modules\Cms\Services;

use App\Models\Faq;
use App\Modules\Cms\Repositories\Contracts\FaqRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LayananFaq
{
    public function __construct(
        private FaqRepositoryInterface $faqRepo,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function dataDaftar(): array
    {
        return $this->faqRepo->semuaBerurutan()
            ->map(fn (Faq $faq): array => $this->dataFaq($faq))
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function dataAktif(): array
    {
        return $this->faqRepo->semuaAktifBerurutan()
            ->map(fn (Faq $faq): array => $this->dataFaq($faq))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): Faq
    {
        return DB::transaction(function () use ($data): Faq {
            $data['urutan'] = $this->faqRepo->urutanBerikutnya();
            $faq = $this->faqRepo->simpan($data);

            activity()
                ->performedOn($faq)
                ->event('faq_created')
                ->withProperties([
                    'id' => $faq->id,
                    'pertanyaan' => $faq->pertanyaan,
                    'changed_fields' => array_keys($data),
                ])
                ->log('FAQ dibuat');

            return $faq;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(Faq $faq, array $data): Faq
    {
        return DB::transaction(function () use ($faq, $data): Faq {
            $faqBaru = $this->faqRepo->perbarui($faq, $data);
            $changedFields = array_values(array_diff(
                array_keys($faq->getChanges()),
                ['updated_at'],
            ));

            activity()
                ->performedOn($faqBaru)
                ->event('faq_updated')
                ->withProperties([
                    'id' => $faqBaru->id,
                    'pertanyaan' => $faqBaru->pertanyaan,
                    'changed_fields' => $changedFields,
                ])
                ->log('FAQ diperbarui');

            return $faqBaru;
        });
    }

    public function hapus(Faq $faq): void
    {
        DB::transaction(function () use ($faq): void {
            $this->faqRepo->hapus($faq);

            activity()
                ->performedOn($faq)
                ->event('faq_deleted')
                ->withProperties([
                    'id' => $faq->id,
                    'pertanyaan' => $faq->pertanyaan,
                ])
                ->log('FAQ dihapus');
        });
    }

    /**
     * @param  array<int, string>  $idBerurutan
     */
    public function urutkan(array $idBerurutan): void
    {
        $idTersedia = $this->faqRepo->semuaIdBerurutan()->all();

        if (
            count($idBerurutan) !== count($idTersedia)
            || array_diff($idTersedia, $idBerurutan) !== []
        ) {
            throw ValidationException::withMessages([
                'faq' => 'Daftar FAQ tidak lengkap atau tidak sesuai.',
            ]);
        }

        DB::transaction(function () use ($idBerurutan): void {
            $this->faqRepo->terapkanUrutan($idBerurutan);

            activity()
                ->event('faq_reordered')
                ->withProperties(['id_berurutan' => $idBerurutan])
                ->log('Urutan FAQ diperbarui');
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function dataFaq(Faq $faq): array
    {
        return [
            'id' => $faq->id,
            'pertanyaan' => $faq->pertanyaan,
            'jawaban' => $faq->jawaban,
            'urutan' => $faq->urutan,
            'aktif' => $faq->aktif,
        ];
    }
}
