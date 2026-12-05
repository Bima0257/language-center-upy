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

            return $this->faqRepo->simpan($data);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(Faq $faq, array $data): Faq
    {
        return $this->faqRepo->perbarui($faq, $data);
    }

    public function hapus(Faq $faq): void
    {
        $this->faqRepo->hapus($faq);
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

        DB::transaction(fn () => $this->faqRepo->terapkanUrutan($idBerurutan));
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
