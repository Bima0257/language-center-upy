<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\PesanPenggunaException;
use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Modules\Pengguna\Services\LayananAutentikasiGoogle;
use App\Services\LayananTujuanSetelahAutentikasi;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

class GoogleAuthController extends Controller
{
    public function __construct(
        private LayananAutentikasiGoogle $layananAutentikasiGoogle,
        private LayananTujuanSetelahAutentikasi $tujuanSetelahAutentikasi,
    ) {}

    public function redirect(Request $request): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $action = $request->query('action', 'login');

        if (! in_array($action, ['login', 'register'])) {
            $action = 'login';
        }

        if (
            ! filled(config('services.google.client_id'))
            || ! filled(config('services.google.client_secret'))
            || ! filled(config('services.google.redirect'))
        ) {
            return redirect()
                ->route($action === 'register' ? 'register' : 'login')
                ->with('error', 'Login dengan Google belum tersedia.');
        }

        session(['google_auth_action' => $action]);
        session(['google_auth_remember' => $request->boolean('remember')]);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $request->has('code') || $request->has('error')) {
            session()->forget(['google_auth_action', 'google_auth_remember', 'state']);

            return redirect()->route('login')
                ->with('error', 'Login dengan Google dibatalkan.');
        }

        $action = session('google_auth_action', 'login');
        $remember = session('google_auth_remember', false);
        session()->forget(['google_auth_action', 'google_auth_remember']);

        try {
            $googleUser = Socialite::driver('google')->user();
            $googleId = (string) $googleUser->getId();
            $googleEmail = $googleUser->getEmail();
            $rawGoogleUser = $googleUser instanceof GoogleUser
                ? $googleUser->getRaw()
                : [];
            $emailVerified = ($rawGoogleUser['email_verified']
                ?? $rawGoogleUser['verified_email']
                ?? false) === true;

            if (blank($googleId)) {
                throw new PesanPenggunaException('Identitas Google tidak valid.');
            }

            if (
                ! is_string($googleEmail)
                || blank($googleEmail)
                || filter_var($googleEmail, FILTER_VALIDATE_EMAIL) === false
            ) {
                throw new PesanPenggunaException('Email Google tidak tersedia.');
            }

            if (! $emailVerified) {
                throw new PesanPenggunaException('Email Google belum terverifikasi.');
            }

            $googleEmail = Str::lower(trim($googleEmail));
            $penggunaDenganGoogle = $this->layananAutentikasiGoogle
                ->temukanDenganGoogleId($googleId);
            $penggunaDenganEmail = $this->layananAutentikasiGoogle
                ->temukanDenganEmail($googleEmail);

            if (
                $penggunaDenganGoogle !== null
                && $penggunaDenganEmail !== null
                && $penggunaDenganGoogle->id !== $penggunaDenganEmail->id
            ) {
                throw new PesanPenggunaException('Identitas Google terhubung ke akun yang berbeda.');
            }

            if (
                $penggunaDenganGoogle === null
                && $penggunaDenganEmail?->google_id !== null
                && $penggunaDenganEmail->google_id !== $googleId
            ) {
                throw new PesanPenggunaException('Email sudah terhubung ke akun Google lain.');
            }

            $pengguna = $penggunaDenganGoogle ?? $penggunaDenganEmail;
            $akunGoogleTanpaPassword = $pengguna !== null
                && $pengguna->google_id === $googleId
                && $pengguna->perluMembuatPassword();

            if ($action === 'register' && $pengguna && ! $akunGoogleTanpaPassword) {
                return redirect()->route('login')
                    ->with('error', 'Akun sudah terdaftar dengan email ini. Silakan login.');
            }

            if ($pengguna) {
                if (! $pengguna->aktif) {
                    return redirect()->route('login')
                        ->with('error', 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.');
                }

                $this->layananAutentikasiGoogle->sinkronkanIdentitasGoogle(
                    $pengguna,
                    $googleId,
                    $googleUser->getAvatar(),
                    $googleEmail,
                );
            } else {
                $googleName = $googleUser->getName();

                if (! is_string($googleName) || blank($googleName)) {
                    $googleName = Str::before($googleEmail, '@') ?: 'Pengguna Google';
                }

                $pengguna = $this->layananAutentikasiGoogle->buatPenggunaGoogle(
                    $googleName,
                    $googleEmail,
                    $googleId,
                    $googleUser->getAvatar(),
                );
            }
        } catch (PesanPenggunaException $e) {
            Log::warning('Google login ditolak', [
                'alasan' => $e->pesanPengguna,
                'action' => $action,
            ]);

            return redirect()->route('login')
                ->with('error', $e->pesanPengguna);
        } catch (\Throwable $e) {
            Log::warning('Google login gagal', [
                'error' => $e->getMessage(),
                'exception' => $e::class,
                'action' => $action,
            ]);

            return redirect()->route('login')
                ->with('error', 'Login dengan Google gagal. Silakan coba lagi.');
        }

        Auth::login($pengguna, $remember);

        if (filled($pengguna->getRememberToken())) {
            $pengguna->rotasiTokenIngat();
            if ($remember) {
                Auth::guard('web')->login($pengguna, true);
            }
        }

        $request->session()->regenerate();
        $pengguna->update(['last_login' => now()]);
        $request->session()->put(
            'auth.session_version',
            $pengguna->rotasiVersiSesi(),
        );

        cookie()->queue(cookie('_logged', '1', config('session.lifetime')));

        if ($pengguna->perluMembuatPassword()) {
            return redirect()->route('google.set-password');
        }

        return $this->tujuanSetelahAutentikasi->redirect($request, $pengguna, route('dasbor'));
    }

    public function showSetPassword(): Response
    {
        $this->pastikanBolehSetPassword();

        return Inertia::render('Auth/SetPassword/index');
    }

    public function storeSetPassword(Request $request): RedirectResponse
    {
        $this->pastikanBolehSetPassword();

        $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        /** @var Pengguna $pengguna */
        $pengguna = auth()->user();
        $pengguna->password = Hash::make($request->password);
        $pengguna->save();

        $guard = Auth::guard('web');
        $remember = $guard instanceof SessionGuard
            && $request->cookies->has($guard->getRecallerName());

        if (filled($pengguna->getRememberToken())) {
            $pengguna->rotasiTokenIngat();

            if ($remember) {
                Auth::guard('web')->login($pengguna, true);
            }
        }

        activity()
            ->performedOn($pengguna)
            ->event('password_created')
            ->log('Password dibuat untuk akun Google');

        $request->session()->put(
            'auth.session_version',
            $pengguna->rotasiVersiSesi(),
        );

        cookie()->queue(cookie('_logged', '1', config('session.lifetime')));

        return $this->tujuanSetelahAutentikasi
            ->redirect($request, $pengguna, route('dasbor'))
            ->with('success', 'Password berhasil dibuat. Sekarang Anda bisa login dengan email dan password.');
    }

    private function pastikanBolehSetPassword(): void
    {
        $pengguna = auth()->user();

        if (! $pengguna instanceof Pengguna || ! $pengguna->perluMembuatPassword()) {
            abort(403, 'Halaman ini hanya tersedia untuk akun Google yang belum membuat password.');
        }
    }
}
