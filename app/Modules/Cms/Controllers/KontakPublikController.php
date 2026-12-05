<?php

namespace App\Modules\Cms\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kontak\SimpanPesanKontakRequest;
use App\Modules\Cms\Services\LayananPesanKontak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class KontakPublikController extends Controller
{
    public function __construct(
        private LayananPesanKontak $layananPesanKontak,
    ) {}

    public function store(SimpanPesanKontakRequest $request): RedirectResponse
    {
        try {
            $this->layananPesanKontak->simpan(
                $request->validated(),
                $request->ip(),
                $request->userAgent(),
            );
        } catch (\Throwable $exception) {
            Log::error('Gagal menyimpan pesan kontak.', [
                'exception' => $exception,
            ]);

            return back()->withErrors([
                'form' => 'Pesan belum berhasil dikirim. Silakan coba kembali.',
            ]);
        }

        return back()->with('success', 'Pesan Anda berhasil dikirim. Terima kasih telah menghubungi kami.');
    }
}
