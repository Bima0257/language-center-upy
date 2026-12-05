<?php

namespace App\Modules\Cms\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\SimpanKeunggulanRequest;
use App\Http\Requests\Cms\UrutkanKeunggulanRequest;
use App\Models\KeunggulanPlatform;
use App\Modules\Cms\Services\LayananKeunggulan;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class KeunggulanController extends Controller
{
    public function __construct(
        private LayananKeunggulan $layananKeunggulan,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Cms/Keunggulan/index', [
            'keunggulan' => $this->layananKeunggulan->dataDaftar(),
            'ikonOptions' => collect(config('keunggulan.ikon'))
                ->map(fn (string $label, string $value): array => [
                    'value' => $value,
                    'label' => $label,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function simpan(SimpanKeunggulanRequest $request): RedirectResponse
    {
        $this->layananKeunggulan->simpan($request->validated());

        return back()->with('success', 'Keunggulan platform berhasil ditambahkan.');
    }

    public function perbarui(
        SimpanKeunggulanRequest $request,
        KeunggulanPlatform $keunggulan,
    ): RedirectResponse {
        $this->layananKeunggulan->perbarui($keunggulan, $request->validated());

        return back()->with('success', 'Keunggulan platform berhasil diperbarui.');
    }

    public function hapus(KeunggulanPlatform $keunggulan): RedirectResponse
    {
        $this->layananKeunggulan->hapus($keunggulan);

        return back()->with('success', 'Keunggulan platform berhasil dihapus.');
    }

    public function urutkan(UrutkanKeunggulanRequest $request): RedirectResponse
    {
        /** @var array<int, string> $idBerurutan */
        $idBerurutan = $request->validated('keunggulan');

        $this->layananKeunggulan->urutkan($idBerurutan);

        return back()->with('success', 'Urutan keunggulan platform berhasil diperbarui.');
    }
}
