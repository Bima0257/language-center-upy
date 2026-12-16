<?php

namespace App\Modules\PelaksanaanUjian\Controllers;

use App\Exceptions\PesanPenggunaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Penilaian\FilterNilaiOfflineMassalRequest;
use App\Http\Requests\Penilaian\FilterNilaiOfflineRequest;
use App\Http\Requests\Penilaian\SimpanNilaiOfflineMassalRequest;
use App\Http\Requests\Penilaian\SimpanNilaiOfflineRequest;
use App\Models\PendaftaranUjian;
use App\Modules\PelaksanaanUjian\Actions\SimpanNilaiOffline;
use App\Modules\PelaksanaanUjian\Actions\SimpanNilaiOfflineMassal;
use App\Modules\PelaksanaanUjian\Services\LayananNilaiOffline;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class NilaiOfflineController extends Controller
{
    public function __construct(
        private LayananNilaiOffline $layananNilaiOffline,
        private SimpanNilaiOffline $simpanNilaiOffline,
        private SimpanNilaiOfflineMassal $simpanNilaiOfflineMassal,
    ) {}

    public function index(FilterNilaiOfflineRequest $request): Response
    {
        return Inertia::render(
            'Admin/NilaiOffline/index',
            $this->layananNilaiOffline->dataDaftar($request->validated()),
        );
    }

    public function massal(FilterNilaiOfflineMassalRequest $request): Response
    {
        return Inertia::render(
            'Admin/NilaiOffline/Massal',
            $this->layananNilaiOffline->dataMassal($request->validated()),
        );
    }

    public function simpanMassal(SimpanNilaiOfflineMassalRequest $request): RedirectResponse
    {
        $tervalidasi = $request->validated();

        try {
            $hasil = $this->simpanNilaiOfflineMassal->execute($tervalidasi['nilai']);
        } catch (PesanPenggunaException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $tujuan = route('admin.nilai-offline.daftar', [
            'program_tes_id' => $tervalidasi['program_tes_id'],
        ]);

        if ($hasil->sertifikatGagal !== []) {
            $ringkasan = implode('; ', array_slice($hasil->sertifikatGagal, 0, 3));

            if (count($hasil->sertifikatGagal) > 3) {
                $ringkasan .= '; dan lainnya.';
            }

            return redirect($tujuan)->with(
                'error',
                "Nilai {$hasil->total} peserta tersimpan, tetapi sertifikat gagal untuk "
                .count($hasil->sertifikatGagal)." peserta: {$ringkasan}",
            );
        }

        return redirect($tujuan)->with(
            'success',
            "Nilai massal berhasil disimpan untuk {$hasil->total} peserta: "
            ."{$hasil->lulus} lulus, {$hasil->tidakLulus} tidak lulus.",
        );
    }

    public function simpan(
        SimpanNilaiOfflineRequest $request,
        PendaftaranUjian $pendaftaranUjian,
    ): RedirectResponse {
        try {
            $hasil = $this->simpanNilaiOffline->execute(
                $pendaftaranUjian,
                $request->validated()['nilai'],
            );
        } catch (PesanPenggunaException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($hasil->sertifikatError !== null) {
            return back()->with(
                'error',
                'Nilai berhasil disimpan, tetapi sertifikat gagal diterbitkan: '.$hasil->sertifikatError,
            );
        }

        if ($hasil->sertifikat !== null) {
            return back()->with('success', 'Nilai berhasil disimpan dan sertifikat berhasil diterbitkan.');
        }

        return back()->with('success', 'Nilai berhasil disimpan. Peserta belum lulus.');
    }
}
