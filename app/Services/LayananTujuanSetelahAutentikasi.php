<?php

namespace App\Services;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LayananTujuanSetelahAutentikasi
{
    public function redirect(
        Request $request,
        Pengguna $pengguna,
        ?string $fallbackUrl = null,
    ): RedirectResponse {
        $request->session()->pull('url.intended');

        return redirect()->to($fallbackUrl ?? route('dasbor', absolute: false));
    }
}
