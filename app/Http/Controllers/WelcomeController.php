<?php

namespace App\Http\Controllers;

use App\Modules\Cms\Services\LayananAlurTes;
use App\Modules\Cms\Services\LayananHeroCarousel;
use App\Modules\DataInduk\Services\LayananProgramTesLanding;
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
            'alurTes' => $this->layananAlurTes->dataAktif(),
        ]);
    }
}
