<?php

namespace App\Services;

use App\Models\Pengguna;
use App\Modules\Identity\Contracts\IdentityContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class LayananTujuanSetelahAutentikasi
{
    public function __construct(
        private IdentityContract $identity,
    ) {}

    public function redirect(
        Request $request,
        Pengguna $pengguna,
        ?string $fallbackUrl = null,
    ): RedirectResponse {
        $fallbackUrl ??= route('dasbor', absolute: false);
        $intendedUrl = $request->session()->pull('url.intended');

        if (! is_string($intendedUrl) || trim($intendedUrl) === '') {
            return redirect()->to($fallbackUrl);
        }

        if (! $this->urlDiizinkan($request, $pengguna, $intendedUrl)) {
            return redirect()->to($fallbackUrl)
                ->with('error', 'Anda tidak memiliki akses ke halaman tersebut. Silakan lanjutkan dari dasbor.');
        }

        return redirect()->to($intendedUrl);
    }

    private function urlDiizinkan(Request $request, Pengguna $pengguna, string $intendedUrl): bool
    {
        if (! $this->hostDiizinkan($request, $intendedUrl)) {
            return false;
        }

        try {
            $route = Route::getRoutes()->match(Request::create($intendedUrl, 'GET'));
        } catch (\Throwable) {
            return false;
        }

        $routeName = $route->getName();

        if (blank($routeName)) {
            return false;
        }

        $middlewares = $route->gatherMiddleware();

        if (
            in_array('route.permission', $middlewares, true)
            && ! $pengguna->hasRole('superadmin')
            && ! $this->identity->userHasPermission($pengguna, $routeName)
        ) {
            return false;
        }

        foreach ($middlewares as $middleware) {
            if (! is_string($middleware) || ! str_starts_with($middleware, 'role:')) {
                continue;
            }

            $roles = array_values(array_filter(explode(',', substr($middleware, 5))));

            if ($roles !== [] && ! $pengguna->hasAnyRole($roles)) {
                return false;
            }
        }

        return true;
    }

    private function hostDiizinkan(Request $request, string $intendedUrl): bool
    {
        $intendedHost = parse_url($intendedUrl, PHP_URL_HOST);

        if (! is_string($intendedHost) || $intendedHost === '') {
            return true;
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($appHost) || $appHost === '') {
            $appHost = $request->getHost();
        }

        return $intendedHost === $appHost;
    }
}
