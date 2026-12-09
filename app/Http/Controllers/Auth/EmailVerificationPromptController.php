<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\LayananTujuanSetelahAutentikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationPromptController extends Controller
{
    public function __construct(
        private LayananTujuanSetelahAutentikasi $tujuanSetelahAutentikasi,
    ) {}

    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|Response
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        return $pengguna->hasVerifiedEmail()
                    ? $this->tujuanSetelahAutentikasi->redirect($request, $pengguna)
                    : Inertia::render('Auth/VerifyEmail/index', ['status' => session('status')]);
    }
}
