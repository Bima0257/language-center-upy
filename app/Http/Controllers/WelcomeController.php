<?php

namespace App\Http\Controllers;

use App\Enums\SubjekPesanKontak;
use App\Modules\Cms\Services\LayananAlurTes;
use App\Modules\Cms\Services\LayananFaq;
use App\Modules\Cms\Services\LayananHeroCarousel;
use App\Modules\Cms\Services\LayananKeunggulan;
use App\Modules\Cms\Services\LayananKontak;
use App\Modules\Cms\Services\LayananTentang;
use App\Modules\Cms\Services\LayananVisiMisi;
use App\Modules\DataInduk\Services\LayananProgramTesLanding;
use App\Modules\Penjadwalan\Services\LayananJadwalLanding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    public function __construct(
        private LayananHeroCarousel $layananHeroCarousel,
        private LayananProgramTesLanding $layananProgramTesLanding,
        private LayananAlurTes $layananAlurTes,
        private LayananFaq $layananFaq,
        private LayananJadwalLanding $layananJadwalLanding,
        private LayananKeunggulan $layananKeunggulan,
        private LayananTentang $layananTentang,
        private LayananVisiMisi $layananVisiMisi,
        private LayananKontak $layananKontak,
    ) {}

    public function __invoke(): Response|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('dasbor');
        }

        return Inertia::render('Welcome/index', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'slides' => $this->layananHeroCarousel->dataAktif(),
            'programTes' => $this->layananProgramTesLanding->dataAktif(),
            'jadwalTes' => $this->layananJadwalLanding->dataMendatang(),
            'alurTes' => $this->layananAlurTes->dataAktif(),
            'faq' => $this->layananFaq->dataAktif(),
            'keunggulan' => $this->layananKeunggulan->dataAktif(),
            'tentang' => $this->layananTentang->dataAktif(),
            'visiMisi' => $this->layananVisiMisi->dataAktif(),
            'kontak' => $this->layananKontak->dataAktif(),
            'subjekKontak' => SubjekPesanKontak::opsi(),
        ]);
    }
}
