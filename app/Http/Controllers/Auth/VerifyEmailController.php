<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifikasiEmailRequest;
use App\Models\Pengguna;
use App\Modules\Pengguna\Services\LayananVerifikasiEmail;
use App\Services\LayananTujuanSetelahAutentikasi;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    private const PESAN_TAUTAN_TIDAK_VALID = 'Tautan verifikasi tidak valid atau sudah kedaluwarsa. Silakan kirim ulang email verifikasi.';

    public function __construct(
        private LayananVerifikasiEmail $layananVerifikasiEmail,
        private LayananTujuanSetelahAutentikasi $tujuanSetelahAutentikasi,
    ) {}

    /**
     * Mark the user's email address as verified from a signed link.
     */
    public function __invoke(VerifikasiEmailRequest $request): RedirectResponse
    {
        $pengguna = $this->layananVerifikasiEmail->temukanPenggunaDariTautan(
            (string) $request->route('id'),
            (string) $request->route('hash'),
        );

        if ($pengguna === null) {
            return redirect()->route('verification.notice')
                ->with('error', self::PESAN_TAUTAN_TIDAK_VALID);
        }

        $penggunaMasuk = $request->user();

        if ($penggunaMasuk instanceof Pengguna && $penggunaMasuk->id !== $pengguna->id) {
            return redirect()->route('verification.notice')
                ->with('error', self::PESAN_TAUTAN_TIDAK_VALID);
        }

        if (! $pengguna->aktif) {
            return redirect()->route('login')
                ->with('error', 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.');
        }

        $this->layananVerifikasiEmail->tandaiEmailTerverifikasi($pengguna);
        $this->layananVerifikasiEmail->mulaiSesiJikaPerlu($request, $pengguna);

        if (! $pengguna->profilTerverifikasi()) {
            return redirect()->route('onboarding.verify-identity', ['email_verified' => 1]);
        }

        return $this->tujuanSetelahAutentikasi->redirect($request, $pengguna);
    }
}
