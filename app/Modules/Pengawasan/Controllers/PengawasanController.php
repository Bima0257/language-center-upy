<?php

namespace App\Modules\Pengawasan\Controllers;

use App\Exceptions\PesanPenggunaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengawasan\FilterPengawasanRequest;
use App\Http\Requests\Pengawasan\HentikanSesiRequest;
use App\Http\Requests\Pengawasan\KoreksiTinjauanRequest;
use App\Http\Requests\Pengawasan\TinjauSesiRequest;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\Keamanan\Actions\HentikanSesi;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\Pengawasan\Actions\TinjauSesi;
use App\Modules\Pengawasan\DTOs\DataKeputusanTinjauan;
use App\Modules\Pengawasan\Services\LayananPengawasan;
use Illuminate\Http\RedirectResponse;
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

    public function dasbor(FilterPengawasanRequest $request): Response
    {
        $pengguna = auth()->user();
        $canViewFlagged = $pengguna instanceof Pengguna
            && $this->punyaIzin($pengguna, 'pengawas.ditandai');
        $canViewDetail = $pengguna instanceof Pengguna
            && $this->punyaIzin($pengguna, 'pengawas.sesi.detail');
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 10);
        $sesiAktif = $this->layananPengawasan->paginateSesiAktif($filters, $perPage);
        $sesiDitandai = $canViewFlagged
            ? $this->layananPengawasan->paginateSesiDitandai(false, $filters, $perPage)
            : null;

        return Inertia::render('Pengawas/Dasbor/index', [
            'sesiAktif' => $sesiAktif->items(),
            'sesiDitandai' => $sesiDitandai?->items() ?? [],
            'totalSesiAktif' => $sesiAktif->total(),
            'totalSesiDitandai' => $sesiDitandai?->total() ?? 0,
            'filters' => $filters,
            'canViewFlagged' => $canViewFlagged,
            'canViewDetail' => $canViewDetail,
            'halamanDitandai' => false,
        ]);
    }

    public function tampilkanSesi(SesiUjian $sesiUjian): Response
    {
        $this->pastikanSesiResmi($sesiUjian);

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
        $sesi->ujian?->unsetRelation('partUjian');
        $sesi->ujian?->unsetRelation('programTes');
        $sesi->unsetRelation('partUjianAktif');
        $sesi->unsetRelation('skemaPenilaian');
        $sesi->makeHidden(['snapshot_penilaian', 'snapshot_identitas']);
        $sesi->pengguna->makeHidden([
            'google_id',
            'avatar_google',
            'nomor_telepon',
            'username',
            'last_login',
            'email_verified_at',
            'aktif',
            'status',
            'created_at',
            'updated_at',
        ]);
        $sesi->pengguna->profilPeserta?->makeHidden([
            'lokasi_ktm',
            'fakultas_id',
            'program_studi_id',
            'tahun_mulai',
            'identitas_terkunci_pada',
            'created_at',
            'updated_at',
        ]);

        return Inertia::render('Pengawas/TinjauanSesi/index', [
            'sesiUjian' => $sesi,
        ]);
    }

    public function hentikan(HentikanSesiRequest $request, SesiUjian $sesiUjian): RedirectResponse
    {
        $this->pastikanSesiResmi($sesiUjian);

        try {
            $this->hentikanSesi->execute($sesiUjian->id, $request->validated('alasan'));
        } catch (PesanPenggunaException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Sesi ujian dihentikan.');
    }

    public function tinjau(TinjauSesiRequest $request, SesiUjian $sesiUjian): RedirectResponse
    {
        $this->pastikanSesiResmi($sesiUjian);

        $tervalidasi = $request->validated();

        $this->tinjauSesi->execute($sesiUjian->id, new DataKeputusanTinjauan(
            status: $tervalidasi['status_tinjauan'],
            catatan: $tervalidasi['catatan_tinjauan'] ?? null,
            peninjauId: auth()->id(),
        ));

        return back()->with('success', 'Keputusan tinjauan disimpan.');
    }

    public function koreksi(KoreksiTinjauanRequest $request, SesiUjian $sesiUjian): RedirectResponse
    {
        $this->pastikanSesiResmi($sesiUjian);

        $tervalidasi = $request->validated();

        $this->tinjauSesi->execute($sesiUjian->id, new DataKeputusanTinjauan(
            status: $tervalidasi['status_tinjauan'],
            catatan: $tervalidasi['catatan_koreksi'],
            peninjauId: auth()->id(),
        ), koreksi: true);

        return back()->with('success', 'Koreksi keputusan tinjauan disimpan.');
    }

    public function sesiDitandai(FilterPengawasanRequest $request): Response
    {
        $pengguna = auth()->user();
        $canViewDetail = $pengguna instanceof Pengguna
            && $this->punyaIzin($pengguna, 'pengawas.sesi.detail');
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 10);
        $sesiDitandai = $this->layananPengawasan->paginateSesiDitandai(false, $filters, $perPage);

        return Inertia::render('Pengawas/Dasbor/index', [
            'sesiAktif' => [],
            'sesiDitandai' => $sesiDitandai->items(),
            'totalSesiAktif' => 0,
            'totalSesiDitandai' => $sesiDitandai->total(),
            'filters' => $filters,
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

    private function pastikanSesiResmi(SesiUjian $sesiUjian): void
    {
        if ($sesiUjian->slot_ujian_id === null) {
            abort(404);
        }
    }
}
