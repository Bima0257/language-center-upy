<?php

namespace App\Modules\Cms\Services;

use App\Models\SlideHero;
use App\Modules\Cms\Repositories\Contracts\SlideHeroRepositoryInterface;
use App\Services\ImageCompressionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LayananHeroCarousel
{
    private const DIREKTORI_GAMBAR = 'hero-slides';

    public function __construct(
        private SlideHeroRepositoryInterface $slideHeroRepo,
        private ImageCompressionService $imageCompression,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function dataDaftar(): array
    {
        return $this->slideHeroRepo->semuaBerurutan()
            ->map(fn (SlideHero $slide): array => $this->dataSlide($slide))
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function dataAktif(): array
    {
        return $this->slideHeroRepo->semuaAktifBerurutan()
            ->map(fn (SlideHero $slide): array => $this->dataSlide($slide))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data, ?UploadedFile $gambar): SlideHero
    {
        $pathGambar = $gambar !== null
            ? $this->imageCompression->storeCompressed($gambar, self::DIREKTORI_GAMBAR)
            : null;

        try {
            return DB::transaction(function () use ($data, $pathGambar): SlideHero {
                $data['gambar'] = $pathGambar;
                $data['urutan'] = $this->slideHeroRepo->urutanBerikutnya();
                $slide = $this->slideHeroRepo->simpan($data);

                activity()
                    ->performedOn($slide)
                    ->event('hero_slide_created')
                    ->withProperties([
                        'id' => $slide->id,
                        'judul' => $slide->judul,
                        'changed_fields' => array_keys($data),
                    ])
                    ->log('Slide hero dibuat');

                return $slide;
            });
        } catch (\Throwable $exception) {
            if ($pathGambar !== null) {
                Storage::disk('public')->delete($pathGambar);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(
        SlideHero $slide,
        array $data,
        ?UploadedFile $gambar,
        bool $hapusGambar = false,
    ): SlideHero {
        unset($data['gambar'], $data['hapus_gambar']);

        $pathGambarBaru = $gambar !== null
            ? $this->imageCompression->storeCompressed($gambar, self::DIREKTORI_GAMBAR)
            : null;
        $pathGambarLama = $slide->gambar;

        try {
            $slide = DB::transaction(function () use ($slide, $data, $pathGambarBaru, $hapusGambar): SlideHero {
                if ($pathGambarBaru !== null) {
                    $data['gambar'] = $pathGambarBaru;
                } elseif ($hapusGambar) {
                    $data['gambar'] = null;
                }

                $slideBaru = $this->slideHeroRepo->perbarui($slide, $data);
                $changedFields = array_values(array_diff(
                    array_keys($slide->getChanges()),
                    ['updated_at'],
                ));

                activity()
                    ->performedOn($slideBaru)
                    ->event('hero_slide_updated')
                    ->withProperties([
                        'id' => $slideBaru->id,
                        'judul' => $slideBaru->judul,
                        'changed_fields' => $changedFields,
                    ])
                    ->log('Slide hero diperbarui');

                return $slideBaru;
            });
        } catch (\Throwable $exception) {
            if ($pathGambarBaru !== null) {
                Storage::disk('public')->delete($pathGambarBaru);
            }

            throw $exception;
        }

        if (filled($pathGambarLama) && $pathGambarLama !== $slide->gambar) {
            Storage::disk('public')->delete($pathGambarLama);
        }

        return $slide;
    }

    public function hapus(SlideHero $slide): void
    {
        $pathGambar = $slide->gambar;

        DB::transaction(function () use ($slide): void {
            $this->slideHeroRepo->hapus($slide);

            activity()
                ->performedOn($slide)
                ->event('hero_slide_deleted')
                ->withProperties([
                    'id' => $slide->id,
                    'judul' => $slide->judul,
                ])
                ->log('Slide hero dihapus');
        });

        if (filled($pathGambar)) {
            Storage::disk('public')->delete($pathGambar);
        }
    }

    /**
     * @param  array<int, string>  $idBerurutan
     */
    public function urutkan(array $idBerurutan): void
    {
        $idTersedia = $this->slideHeroRepo->semuaIdBerurutan()->all();

        if (
            count($idBerurutan) !== count($idTersedia)
            || array_diff($idTersedia, $idBerurutan) !== []
        ) {
            throw ValidationException::withMessages([
                'slide' => 'Daftar slide tidak lengkap atau tidak sesuai.',
            ]);
        }

        DB::transaction(function () use ($idBerurutan): void {
            $this->slideHeroRepo->terapkanUrutan($idBerurutan);

            activity()
                ->event('hero_slide_reordered')
                ->withProperties(['id_berurutan' => $idBerurutan])
                ->log('Urutan slide hero diperbarui');
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function dataSlide(SlideHero $slide): array
    {
        return [
            'id' => $slide->id,
            'judul' => $slide->judul,
            'subjudul' => $slide->subjudul,
            'gambar_url' => filled($slide->gambar)
                ? Storage::disk('public')->url($slide->gambar)
                : null,
            'teks_alternatif' => $slide->teks_alternatif,
            'label_cta' => $slide->label_cta,
            'url_cta' => $slide->url_cta,
            'urutan' => $slide->urutan,
            'aktif' => $slide->aktif,
        ];
    }
}
