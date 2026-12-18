<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Modules\Pengguna\Services\LayananVerifikasiEmail;
use App\Services\LayananTujuanSetelahAutentikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationPromptController extends Controller
{
    public function __construct(
        private LayananTujuanSetelahAutentikasi $tujuanSetelahAutentikasi,
        private LayananVerifikasiEmail $layananVerifikasiEmail,
    ) {}

    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|Response
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        if (! $pengguna->hasVerifiedEmail()) {
            $dataHalaman = $this->layananVerifikasiEmail->dataHalaman($pengguna);

            return Inertia::render('Auth/VerifyEmail/index', [
                'status' => session('status'),
                'sisaDetik' => $dataHalaman['sisaDetik'],
                'bisaKirimUlang' => $dataHalaman['bisaKirimUlang'],
            ]);
        }

        if (! $pengguna->profilTerverifikasi()) {
            return redirect()->route('onboarding.verify-identity');
        }

        return $this->tujuanSetelahAutentikasi->redirect($request, $pengguna);
    }
}
