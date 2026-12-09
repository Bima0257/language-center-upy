<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use App\Modules\Identity\Contracts\IdentityContract;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnforceRoutePermission
{
    public function __construct(
        private IdentityContract $identity,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = $request->user();

        if (! $pengguna instanceof Pengguna) {
            Log::warning('Akses route ditolak: pengguna tidak valid.', [
                'route' => $request->route()?->getName(),
            ]);

            abort(403);
        }

        if ($this->identity->userHasRole($pengguna, 'superadmin')) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        if (blank($routeName)) {
            Log::warning('Akses route ditolak: route tidak memiliki nama.', [
                'pengguna_id' => $pengguna->id,
            ]);

            abort(403);
        }

        if (! $this->identity->userHasPermission($pengguna, $routeName)) {
            Log::warning('Akses route ditolak: permission tidak dimiliki.', [
                'pengguna_id' => $pengguna->id,
                'route' => $routeName,
                'roles' => $pengguna->getRoleNames()->values()->all(),
            ]);

            abort(403);
        }

        return $next($request);
    }
}
