<?php

namespace App\Http\Controllers;

use App\Modules\DataInduk\Services\LayananProgramTesLanding;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class ProgramTesPublikController extends Controller
{
    public function __construct(
        private LayananProgramTesLanding $layananProgramTesLanding,
    ) {}

    public function __invoke(string $programTes): Response
    {
        $detail = $this->layananProgramTesLanding->detailAktif($programTes);

        abort_if($detail === null, 404);

        return Inertia::render('ProgramTes/Show', [
            'program' => $detail,
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
    }
}
