<?php

namespace App\Modules\Ujian\Controllers;

use App\Exceptions\PesanPenggunaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ujian\FilterUjianRequest;
use App\Http\Requests\Ujian\PerbaruiUjianRequest;
use App\Http\Requests\Ujian\SimpanUjianRequest;
use App\Models\Ujian;
use App\Modules\DataInduk\Services\LayananDataInduk;
use App\Modules\Ujian\Services\LayananUjian;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UjianController extends Controller
{
    public function __construct(
        private LayananUjian $layananUjian,
        private LayananDataInduk $layananDataInduk,
    ) {}

    public function daftar(FilterUjianRequest $request): Response
    {
        $filter = $request->validated();

        return Inertia::render('Admin/Ujian/index', $this->layananUjian->dataDaftar(
            $filter['program_tes_id'] ?? null,
            $filter['pelaksanaan'] ?? null,
        ) + [
            'bankSoal' => $this->layananUjian->bankSoalAktif(),
            'bankDenganSection' => $this->layananUjian->bankDenganSection(),
            'programStudi' => $this->layananDataInduk->programStudiUntukFormUjian(),
        ]);
    }

    public function tambah(): Response
    {
        return Inertia::render('Admin/Ujian/create', $this->layananUjian->dataTambah() + [
            'programTes' => $this->layananDataInduk->programTesAktif(),
            'bankSoal' => $this->layananUjian->bankSoalAktif(),
            'programStudi' => $this->layananDataInduk->programStudiUntukFormUjian(),
        ]);
    }

    public function simpan(SimpanUjianRequest $request): RedirectResponse
    {
        $ujian = $this->layananUjian->buatDenganPart($request->validated());
        $pesan = $ujian->adalahOffline()
            ? 'Ujian offline berhasil dibuat tanpa bank soal.'
            : "Ujian berhasil dibuat. {$ujian->partUjian->count()} part otomatis dibuat.";

        return to_route('admin.ujian.daftar', [
            'program_tes_id' => $ujian->program_tes_id,
            'pelaksanaan' => $ujian->pelaksanaan->value,
        ])->with('success', $pesan);
    }

    public function detail(Ujian $ujian): Response
    {
        return Inertia::render('Admin/Ujian/show', $this->layananUjian->dataDetail($ujian));
    }

    public function pratinjau(Ujian $ujian): Response
    {
        return Inertia::render('Ujian/PratinjauPengerjaan/index', $this->layananUjian->dataPratinjau($ujian) + [
            'backUrl' => route('admin.ujian.detail', $ujian),
            'manageUrl' => route('admin.ujian.detail', $ujian),
        ]);
    }

    public function sinkronkanPart(Ujian $ujian): RedirectResponse
    {
        try {
            $dibuat = $this->layananUjian->sinkronkanPart($ujian);
        } catch (PesanPenggunaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            $dibuat
                ? "{$dibuat} part baru berhasil disinkronkan."
                : 'Tidak ada part baru yang perlu disinkronkan.',
        );
    }

    public function perbarui(PerbaruiUjianRequest $request, Ujian $ujian): RedirectResponse
    {
        $this->layananUjian->perbarui($ujian, $request->validated());

        return back()->with('success', 'Ujian diperbarui.');
    }

    public function hapus(Ujian $ujian): RedirectResponse
    {
        try {
            $this->layananUjian->hapus($ujian);
        } catch (PesanPenggunaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return to_route('admin.ujian.daftar')
            ->with('success', 'Ujian dihapus.');
    }
}
