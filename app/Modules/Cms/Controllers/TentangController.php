<?php

namespace App\Modules\Cms\Controllers;

use App\Exceptions\PesanPenggunaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\PerbaruiTentangRequest;
use App\Modules\Cms\Services\LayananTentang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class TentangController extends Controller
{
    public function __construct(
        private LayananTentang $layananTentang,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Cms/Tentang/index', [
            'tentang' => $this->layananTentang->data(),
        ]);
    }

    public function perbarui(PerbaruiTentangRequest $request): RedirectResponse
    {
        /** @var UploadedFile|null $gambar */
        $gambar = $request->file('gambar');

        try {
            $this->layananTentang->simpanAtauPerbarui(
                $request->validated(),
                $gambar,
                $request->boolean('hapus_gambar'),
            );
        } catch (PesanPenggunaException $exception) {
            return back()->withErrors(['gambar' => $exception->getMessage()]);
        }

        return back()->with('success', 'Konten Tentang berhasil disimpan.');
    }
}
