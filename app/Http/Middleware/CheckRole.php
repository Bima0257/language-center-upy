<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $pengguna = $request->user();

        if (! $pengguna instanceof Pengguna || ! $pengguna->hasAnyRole($roles)) {
            Log::warning('Akses route ditolak: role tidak sesuai.', [
                'pengguna_id' => $pengguna?->getAuthIdentifier(),
                'route' => $request->route()?->getName(),
                'roles_required' => $roles,
                'roles_owned' => $pengguna instanceof Pengguna
                    ? $pengguna->getRoleNames()->values()->all()
                    : [],
            ]);

            abort(403, __('auth.unauthorized'));
        }

        return $next($request);
    }
}
