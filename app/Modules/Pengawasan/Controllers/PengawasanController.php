<?php

namespace App\Modules\Pengawasan\Controllers;

use App\Exceptions\PesanPenggunaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengawasan\HentikanSesiRequest;
use App\Http\Requests\Pengawasan\KoreksiTinjauanRequest;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\Keamanan\Actions\HentikanSesi;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\Pengawasan\Actions\TinjauSesi;
use App\Modules\Pengawasan\DTOs\DataKeputusanTinjauan;
use App\Modules\Pengawasan\Services\LayananPengawasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PengawasanController extends Controller
{
    public function __construct(
        private LayananPengawasan $layananPengawasan,
        private TinjauSesi $tinjauSesi,
        private HentikanSesi $hentikanSesi,
        private SesiUjianRepositoryInterface $sesiRepo,
        private IdentityContract $identity,
    ) {}

    public function dasbor(): Response
    {
        $pengguna = auth()->user();
        $canViewFlagged = $pengguna instanceof Pengguna
            && $this->punyaIzin($pengguna, 'pengawas.ditandai');
        $canViewDetail = $pengguna instanceof Pengguna
            && $this->punyaIzin($pengguna, 'pengawas.sesi.detail');

        return Inertia::render('Pengawas/Dasbor/index', [
            'sesiAktif' => $this->layananPengawasan->ambilSesiAktif(),
            'sesiDitandai' => $canViewFlagged
                ? $this->layananPengawasan->ambilSesiDitandai()
                : collect(),
            'canViewFlagged' => $canViewFlagged,
            'canViewDetail' => $canViewDetail,
            'halamanDitandai' => false,
        ]);
    }

    public function tampilkanSesi(SesiUjian $sesiUjian): Response
    {
        $sesi = $this->sesiRepo->findOrFail($sesiUjian->id);

        $sesi->loadMissing([
            'pengguna.profilPeserta',
            'catatanPelanggaran',
            'ujian.programTes',
            'slotUjian.periodeUjian.ujian.programTes',
            'peninjau:id,name',
            'hasilPenilaian.section',
        ]);
        $sesi->setAttribute('batas_pelanggaran', $sesi->batasPelanggaranMaksimum());

        return Inertia::render('Pengawas/TinjauanSesi/index', [
            'sesiUjian' => $sesi,
        ]);
    }

    public function hentikan(HentikanSesiRequest $request, SesiUjian $sesiUjian): RedirectResponse
    {
        try {
            $this->hentikanSesi->execute($sesiUjian->id, $request->validated('alasan'));
        } catch (PesanPenggunaException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Sesi ujian dihentikan.');
    }

    public function tinjau(Request $request, SesiUjian $sesiUjian): RedirectResponse
    {
        $tervalidasi = $request->validate([
            'status_tinjauan' => ['required', 'in:sah,ujian_ulang,dibatalkan'],
            'catatan_tinjauan' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->tinjauSesi->execute($sesiUjian->id, new DataKeputusanTinjauan(
            status: $tervalidasi['status_tinjauan'],
            catatan: $tervalidasi['catatan_tinjauan'] ?? null,
            peninjauId: auth()->id(),
        ));

        return back()->with('success', 'Keputusan tinjauan disimpan.');
    }

    public function koreksi(KoreksiTinjauanRequest $request, SesiUjian $sesiUjian): RedirectResponse
    {
        $tervalidasi = $request->validated();

        $this->tinjauSesi->execute($sesiUjian->id, new DataKeputusanTinjauan(
            status: $tervalidasi['status_tinjauan'],
            catatan: $tervalidasi['catatan_koreksi'],
            peninjauId: auth()->id(),
        ), koreksi: true);

        return back()->with('success', 'Koreksi keputusan tinjauan disimpan.');
    }

    public function sesiDitandai(): Response
    {
        $pengguna = auth()->user();
        $canViewDetail = $pengguna instanceof Pengguna
            && $this->punyaIzin($pengguna, 'pengawas.sesi.detail');

        return Inertia::render('Pengawas/Dasbor/index', [
            'sesiAktif' => collect(),
            'sesiDitandai' => $this->layananPengawasan->ambilSesiDitandai(),
            'canViewFlagged' => true,
            'canViewDetail' => $canViewDetail,
            'halamanDitandai' => true,
        ]);
    }

    private function punyaIzin(Pengguna $pengguna, string $permission): bool
    {
        return $this->identity->userHasRole($pengguna, 'superadmin')
            || $this->identity->userHasPermission($pengguna, $permission);
    }
}
