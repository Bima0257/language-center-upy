<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\PesanPenggunaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifikasiKodeOtpRequest;
use App\Models\Pengguna;
use App\Modules\Pengguna\Services\LayananVerifikasiEmail;
use App\Services\LayananTujuanSetelahAutentikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VerificationCodeController extends Controller
{
    public function __construct(
        private LayananVerifikasiEmail $layananVerifikasiEmail,
        private LayananTujuanSetelahAutentikasi $tujuanSetelahAutentikasi,
    ) {}

    public function send(Request $request): RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        if ($pengguna->hasVerifiedEmail()) {
            return $this->tujuanSetelahVerifikasi($request, $pengguna);
        }

        try {
            $this->layananVerifikasiEmail->kirimKodeUlang($pengguna);
        } catch (PesanPenggunaException $exception) {
            return back()->with('error', $exception->pesanPengguna);
        } catch (\Throwable $exception) {
            Log::error('Kode verifikasi gagal dikirim ulang.', [
                'pengguna_id' => $pengguna->id,
                'error' => $exception->getMessage(),
            ]);

            return back()->with(
                'error',
                'Gagal mengirim kode verifikasi. Silakan coba lagi beberapa saat lagi.',
            );
        }

        return back()->with('status', 'verification-code-sent');
    }

    public function verify(VerifikasiKodeOtpRequest $request): RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        if ($pengguna->hasVerifiedEmail()) {
            return $this->tujuanSetelahVerifikasi($request, $pengguna);
        }

        $this->layananVerifikasiEmail->verifikasiKode(
            $pengguna,
            (string) $request->validated('kode'),
        );

        return $this->tujuanSetelahVerifikasi($request, $pengguna);
    }

    private function tujuanSetelahVerifikasi(Request $request, Pengguna $pengguna): RedirectResponse
    {
        if (! $pengguna->profilTerverifikasi()) {
            return redirect()->route('onboarding.verify-identity');
        }

        return $this->tujuanSetelahAutentikasi->redirect($request, $pengguna);
    }
}
