<?php

namespace App\Modules\Cms\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\PerbaruiKontakRequest;
use App\Modules\Cms\Services\LayananKontak;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class KontakController extends Controller
{
    public function __construct(
        private LayananKontak $layananKontak,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Cms/Kontak/index', [
            'kontak' => $this->layananKontak->data(),
        ]);
    }

    public function perbarui(PerbaruiKontakRequest $request): RedirectResponse
    {
        $this->layananKontak->simpanAtauPerbarui($request->validated());

        return back()->with('success', 'Konten Kontak & Social Media berhasil disimpan.');
    }
}
