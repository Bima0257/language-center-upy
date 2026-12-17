<?php

namespace App\Modules\Pengguna\Services;

use App\Models\Pengguna;
use App\Modules\Pengguna\Repositories\Contracts\PenggunaRepositoryInterface;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LayananVerifikasiEmail
{
    public function __construct(
        private PenggunaRepositoryInterface $penggunaRepo,
    ) {}

    public function temukanPenggunaDariTautan(string $id, string $hash): ?Pengguna
    {
        $pengguna = $this->penggunaRepo->temukan($id);

        if (
            $pengguna === null
            || ! hash_equals(sha1($pengguna->getEmailForVerification()), $hash)
        ) {
            return null;
        }

        return $pengguna;
    }

    public function tandaiEmailTerverifikasi(Pengguna $pengguna): void
    {
        if (! $pengguna->hasVerifiedEmail() && $pengguna->markEmailAsVerified()) {
            event(new Verified($pengguna));
        }
    }

    public function mulaiSesiJikaPerlu(Request $request, Pengguna $pengguna): void
    {
        if ($request->user() instanceof Pengguna) {
            return;
        }

        Auth::login($pengguna);
        $request->session()->regenerate();
        $pengguna->update(['last_login' => now()]);
        $request->session()->put('auth.session_version', (int) $pengguna->session_version);
        cookie()->queue(cookie('_logged', '1', config('session.lifetime')));
    }
}
