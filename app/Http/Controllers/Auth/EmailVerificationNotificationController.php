<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\LayananTujuanSetelahAutentikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EmailVerificationNotificationController extends Controller
{
    public function __construct(
        private LayananTujuanSetelahAutentikasi $tujuanSetelahAutentikasi,
    ) {}

    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        if ($pengguna->hasVerifiedEmail()) {
            return $this->tujuanSetelahAutentikasi->redirect($request, $pengguna);
        }

        try {
            $pengguna->sendEmailVerificationNotification();
        } catch (\Throwable $exception) {
            Log::error('Email verifikasi gagal dikirim ulang.', [
                'pengguna_id' => $pengguna->id,
                'error' => $exception->getMessage(),
            ]);

            return back()->with(
                'error',
                'Gagal mengirim email verifikasi. Silakan coba lagi beberapa saat lagi.',
            );
        }

        return back()->with('status', 'verification-link-sent');
    }
}
