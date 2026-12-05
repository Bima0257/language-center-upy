<?php

namespace App\Modules\Cms\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\PerbaruiVisiMisiRequest;
use App\Modules\Cms\Services\LayananVisiMisi;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class VisiMisiController extends Controller
{
    public function __construct(
        private LayananVisiMisi $layananVisiMisi,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Cms/VisiMisi/index', [
            'visiMisi' => $this->layananVisiMisi->data(),
        ]);
    }

    public function perbarui(PerbaruiVisiMisiRequest $request): RedirectResponse
    {
        $this->layananVisiMisi->simpanAtauPerbarui($request->validated());

        return back()->with('success', 'Konten Visi & Misi berhasil disimpan.');
    }
}
