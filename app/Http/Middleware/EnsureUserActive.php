<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = Auth::guard('web')->user();

        if (! $pengguna instanceof Pengguna || $pengguna->aktif) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            abort(401, 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.');
        }

        return redirect()->route('login')
            ->with('error', 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.')
            ->withCookie(cookie()->forget('_logged'));
    }
}
