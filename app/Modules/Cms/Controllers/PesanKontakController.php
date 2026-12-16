<?php

namespace App\Modules\Cms\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\FilterPesanKontakRequest;
use App\Models\PesanKontak;
use App\Modules\Cms\Services\LayananPesanKontak;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PesanKontakController extends Controller
{
    public function __construct(
        private LayananPesanKontak $layananPesanKontak,
    ) {}

    public function index(FilterPesanKontakRequest $request): Response
    {
        $validated = $request->validated();
        $filters = [
            'q' => $validated['q'] ?? null,
            'status' => $validated['f_status'] ?? null,
        ];
        $perPage = (int) ($validated['per_page'] ?? 15);

        return Inertia::render('Admin/Cms/PesanKontak/index', [
            'pesanKontak' => $this->layananPesanKontak->dataDaftar($filters, $perPage),
            'filters' => $filters,
        ]);
    }

    public function baca(PesanKontak $pesanKontak): RedirectResponse
    {
        $this->layananPesanKontak->tandaiDibaca($pesanKontak);

        return back()->with('success', 'Pesan ditandai sudah dibaca.');
    }
}
