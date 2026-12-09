<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Pengguna;
use App\Services\LayananTujuanSetelahAutentikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private LayananTujuanSetelahAutentikasi $tujuanSetelahAutentikasi,
    ) {}

    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login/index', [
            'canResetPassword' => Route::has('password.request'),
            'canUseGoogle' => filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret'))
                && filled(config('services.google.redirect')),
            'status' => session('status'),
            'resetPasswordCompleted' => (bool) session('reset_password_completed'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        /** @var Pengguna $pengguna */
        $pengguna = $request->user();
        $remember = $request->boolean('remember');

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

        return $this->tujuanSetelahAutentikasi->redirect($request, $pengguna);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        cookie()->queue(cookie()->forget('_logged'));

        return redirect('/');
    }
}
