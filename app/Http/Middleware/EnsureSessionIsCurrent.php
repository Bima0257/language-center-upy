<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionIsCurrent
{
    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = Auth::guard('web')->user();

        if (! $pengguna instanceof Pengguna) {
            return $next($request);
        }

        $sessionVersion = $request->session()->get('auth.session_version');

        if ($sessionVersion === null) {
            $request->session()->put(
                'auth.session_version',
                (int) $pengguna->session_version,
            );

            return $next($request);
        }

        if ((int) $sessionVersion === (int) $pengguna->session_version) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            abort(401, 'Sesi Anda telah berakhir. Silakan login kembali.');
        }

        return redirect()->route('login')
            ->with('error', 'Sesi Anda telah berakhir. Silakan login kembali.')
            ->withCookie(cookie()->forget('_logged'));
    }
}
