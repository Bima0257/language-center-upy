<?php

namespace App\Modules\Cms\Controllers;

use App\Exceptions\PesanPenggunaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\PerbaruiSlideHeroRequest;
use App\Http\Requests\Cms\SimpanSlideHeroRequest;
use App\Http\Requests\Cms\UrutkanSlideHeroRequest;
use App\Models\SlideHero;
use App\Modules\Cms\Services\LayananHeroCarousel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class HeroCarouselController extends Controller
{
    public function __construct(
        private LayananHeroCarousel $layananHeroCarousel,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Cms/HeroCarousel/index', [
            'slides' => $this->layananHeroCarousel->dataDaftar(),
        ]);
    }

    public function simpan(SimpanSlideHeroRequest $request): RedirectResponse
    {
        /** @var UploadedFile|null $gambar */
        $gambar = $request->file('gambar');

        try {
            $this->layananHeroCarousel->simpan($request->validated(), $gambar);
        } catch (PesanPenggunaException $exception) {
            return back()->withErrors(['gambar' => $exception->getMessage()]);
        }

        return back()->with('success', 'Slide hero berhasil ditambahkan.');
    }

    public function perbarui(PerbaruiSlideHeroRequest $request, SlideHero $slideHero): RedirectResponse
    {
        /** @var UploadedFile|null $gambar */
        $gambar = $request->file('gambar');

        try {
            $this->layananHeroCarousel->perbarui(
                $slideHero,
                $request->validated(),
                $gambar,
                $request->boolean('hapus_gambar'),
            );
        } catch (PesanPenggunaException $exception) {
            return back()->withErrors(['gambar' => $exception->getMessage()]);
        }

        return back()->with('success', 'Slide hero berhasil diperbarui.');
    }

    public function hapus(SlideHero $slideHero): RedirectResponse
    {
        $this->layananHeroCarousel->hapus($slideHero);

        return back()->with('success', 'Slide hero berhasil dihapus.');
    }

    public function urutkan(UrutkanSlideHeroRequest $request): RedirectResponse
    {
        /** @var array<int, string> $idBerurutan */
        $idBerurutan = $request->validated('slide');

        $this->layananHeroCarousel->urutkan($idBerurutan);

        return back()->with('success', 'Urutan slide hero berhasil diperbarui.');
    }
}
