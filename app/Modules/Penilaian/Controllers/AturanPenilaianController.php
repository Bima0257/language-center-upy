<?php

namespace App\Modules\Penilaian\Controllers;

use App\Exceptions\PesanPenggunaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Penilaian\SimpanAturanPenilaianRequest;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\SkemaPenilaian;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AturanPenilaianController extends Controller
{
    public function __construct(
        private LayananAturanPenilaian $layananAturan,
    ) {}

    public function daftar(): Response
    {
        return Inertia::render(
            'Admin/DataInduk/AturanPenilaian/index',
            $this->layananAturan->dataDaftar(),
        );
    }

    public function detail(ProgramTes $programTes): Response
    {
        return Inertia::render(
            'Admin/DataInduk/AturanPenilaian/ProgramTes/index',
            $this->layananAturan->dataDetail($programTes),
        );
    }

    public function ubah(SkemaPenilaian $skema, Section $section): Response
    {
        return Inertia::render(
            'Admin/DataInduk/AturanPenilaian/ProgramTes/Ubah/index',
            $this->layananAturan->dataUbah($skema, $section),
        );
    }

    public function perbarui(
        SimpanAturanPenilaianRequest $request,
        SkemaPenilaian $skema,
        Section $section,
    ): RedirectResponse {
        try {
            $this->layananAturan->simpanAturan($skema, $section, $request->validated());
        } catch (ModelNotFoundException) {
            abort(404);
        } catch (PesanPenggunaException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return to_route('admin.data-induk.aturan-penilaian.program-tes.daftar', $skema->program_tes_id)
            ->with('success', 'Aturan penilaian berhasil disimpan.');
    }

    public function simulasi(Request $request, SkemaPenilaian $skema): RedirectResponse
    {
        $tervalidasi = $request->validate([
            'jumlah_benar' => ['required', 'array'],
            'jumlah_benar.*' => ['integer', 'min:0'],
        ]);

        try {
            $hasil = $this->layananAturan->simulasi($skema, $tervalidasi['jumlah_benar']);
        } catch (PesanPenggunaException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('simulasi', $hasil);
    }
}
