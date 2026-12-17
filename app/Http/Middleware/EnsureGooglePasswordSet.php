<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGooglePasswordSet
{
    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = $request->user();

        if (! $pengguna instanceof Pengguna || ! $pengguna->perluMembuatPassword()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Buat password terlebih dahulu sebelum melanjutkan.',
                'redirect' => route('google.set-password'),
            ], 409);
        }

        return redirect()->route('google.set-password');
    }
}
