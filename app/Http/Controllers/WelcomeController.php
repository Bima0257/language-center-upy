<?php

namespace App\Http\Controllers;

use App\Modules\Cms\Services\LayananHeroCarousel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    public function __construct(
        private LayananHeroCarousel $layananHeroCarousel,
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
        ]);
    }
}
