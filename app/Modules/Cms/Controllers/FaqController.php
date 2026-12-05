<?php

namespace App\Modules\Cms\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\SimpanFaqRequest;
use App\Http\Requests\Cms\UrutkanFaqRequest;
use App\Models\Faq;
use App\Modules\Cms\Services\LayananFaq;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FaqController extends Controller
{
    public function __construct(
        private LayananFaq $layananFaq,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Cms/Faq/index', [
            'faq' => $this->layananFaq->dataDaftar(),
        ]);
    }

    public function simpan(SimpanFaqRequest $request): RedirectResponse
    {
        $this->layananFaq->simpan($request->validated());

        return back()->with('success', 'FAQ berhasil ditambahkan.');
    }

    public function perbarui(SimpanFaqRequest $request, Faq $faq): RedirectResponse
    {
        $this->layananFaq->perbarui($faq, $request->validated());

        return back()->with('success', 'FAQ berhasil diperbarui.');
    }

    public function hapus(Faq $faq): RedirectResponse
    {
        $this->layananFaq->hapus($faq);

        return back()->with('success', 'FAQ berhasil dihapus.');
    }

    public function urutkan(UrutkanFaqRequest $request): RedirectResponse
    {
        /** @var array<int, string> $idBerurutan */
        $idBerurutan = $request->validated('faq');

        $this->layananFaq->urutkan($idBerurutan);

        return back()->with('success', 'Urutan FAQ berhasil diperbarui.');
    }
}
