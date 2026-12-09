<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\LayananTujuanSetelahAutentikasi;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    public function __construct(
        private LayananTujuanSetelahAutentikasi $tujuanSetelahAutentikasi,
    ) {}

    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();
        $fallbackUrl = route('dasbor', absolute: false).'?verified=1';

        if ($pengguna->hasVerifiedEmail()) {
            return $this->tujuanSetelahAutentikasi->redirect($request, $pengguna, $fallbackUrl);
        }

        if ($pengguna->markEmailAsVerified()) {
            event(new Verified($pengguna));
        }

        return $this->tujuanSetelahAutentikasi->redirect($request, $pengguna, $fallbackUrl);
    }
}
