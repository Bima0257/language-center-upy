<?php

namespace App\Services;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class LayananTujuanSetelahAutentikasi
{
    public function redirect(
        Request $request,
        Pengguna $pengguna,
        ?string $fallbackUrl = null,
    ): RedirectResponse {
        $intended = $request->session()->pull('url.intended');
        $tujuanVerifikasi = $fallbackUrl === null && is_string($intended)
            ? $this->tujuanVerifikasiInternal($request, $intended)
            : null;

        if ($tujuanVerifikasi !== null) {
            return redirect()->to($tujuanVerifikasi);
        }

        return redirect()->to($fallbackUrl ?? route('dasbor', absolute: false));
    }

    private function tujuanVerifikasiInternal(Request $request, string $url): ?string
    {
        $bagian = parse_url($url);

        if ($bagian === false) {
            return null;
        }

        $host = $bagian['host'] ?? null;
        $hostAplikasi = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (
            $host !== null
            && ! in_array($host, array_filter([$request->getHost(), $hostAplikasi]), true)
        ) {
            return null;
        }

        $path = (string) ($bagian['path'] ?? '');

        if ($path === '') {
            return null;
        }

        $query = isset($bagian['query']) && $bagian['query'] !== ''
            ? '?'.$bagian['query']
            : '';
        $tujuan = $path.$query;

        try {
            $route = Route::getRoutes()->match(Request::create($tujuan, 'GET'));
        } catch (\Throwable) {
            return null;
        }

        return $route->getName() === 'verification.verify' ? $tujuan : null;
    }
}
