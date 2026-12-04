<?php

namespace App\Modules\Cms\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\SimpanLangkahAlurTesRequest;
use App\Http\Requests\Cms\UrutkanLangkahAlurTesRequest;
use App\Models\LangkahAlurTes;
use App\Modules\Cms\Services\LayananAlurTes;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LangkahAlurTesController extends Controller
{
    public function __construct(
        private LayananAlurTes $layananAlurTes,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Cms/AlurTes/index', [
            'langkah' => $this->layananAlurTes->dataDaftar(),
        ]);
    }

    public function simpan(SimpanLangkahAlurTesRequest $request): RedirectResponse
    {
        $this->layananAlurTes->simpan($request->validated());

        return back()->with('success', 'Langkah alur tes berhasil ditambahkan.');
    }

    public function perbarui(
        SimpanLangkahAlurTesRequest $request,
        LangkahAlurTes $langkahAlurTes,
    ): RedirectResponse {
        $this->layananAlurTes->perbarui($langkahAlurTes, $request->validated());

        return back()->with('success', 'Langkah alur tes berhasil diperbarui.');
    }

    public function hapus(LangkahAlurTes $langkahAlurTes): RedirectResponse
    {
        $this->layananAlurTes->hapus($langkahAlurTes);

        return back()->with('success', 'Langkah alur tes berhasil dihapus.');
    }

    public function urutkan(UrutkanLangkahAlurTesRequest $request): RedirectResponse
    {
        /** @var array<int, string> $idBerurutan */
        $idBerurutan = $request->validated('langkah');

        $this->layananAlurTes->urutkan($idBerurutan);

        return back()->with('success', 'Urutan langkah alur tes berhasil diperbarui.');
    }
}
