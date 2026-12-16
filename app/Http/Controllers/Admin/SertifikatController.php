<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PesanPenggunaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DataInduk\CabutSertifikatRequest;
use App\Http\Requests\DataInduk\CekSertifikatRequest;
use App\Http\Requests\DataInduk\FilterSertifikatRequest;
use App\Http\Requests\DataInduk\SimpanSertifikatRequest;
use App\Models\Pengguna;
use App\Models\ProgramTes;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Models\Ujian;
use App\Modules\DataInduk\Actions\CabutSertifikat;
use App\Modules\DataInduk\Actions\TerbitkanSertifikat;
use App\Modules\DataInduk\Repositories\Contracts\ProgramTesRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;
use App\Modules\DataInduk\Services\LayananDataInduk;
use App\Modules\DataInduk\Services\LayananSertifikat;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SertifikatController extends Controller
{
    public function __construct(
        private LayananDataInduk $layananDataInduk,
        private LayananSertifikat $layananSertifikat,
        private SertifikatRepositoryInterface $sertifikatRepo,
        private ProgramTesRepositoryInterface $programTesRepo,
        private UjianRepositoryInterface $ujianRepo,
        private SesiUjianRepositoryInterface $sesiRepo,
        private TerbitkanSertifikat $terbitkanSertifikat,
        private CabutSertifikat $cabutSertifikat,
        private IdentityContract $identity,
    ) {}

    public function index(FilterSertifikatRequest $request): Response
    {
        $filter = $this->filterData($request->validated());
        $perPage = (int) ($request->validated()['per_page'] ?? 10);

        return Inertia::render(
            'Admin/DataInduk/Sertifikat/index',
            $this->layananDataInduk->dataDaftarSertifikat($filter, $perPage) + [
                'filters' => $filter,
                'programTes' => $this->opsiProgramTes(),
                'ujian' => $this->opsiUjian(),
                'statuses' => [
                    ['value' => 'aktif', 'label' => 'Aktif'],
                    ['value' => 'kadaluarsa', 'label' => 'Kadaluarsa'],
                    ['value' => 'dicabut', 'label' => 'Dicabut'],
                ],
                'today' => now()->toDateString(),
                'sesiLulus' => $this->kandidatPenerbitanManual(),
            ],
        );
    }

    public function scan(CekSertifikatRequest $request, ?string $token = null): Response
    {
        $nomor = trim((string) ($request->validated('nomor') ?? ''));

        $sertifikat = $token !== null
            ? $this->sertifikatRepo->temukanDenganToken($token)
            : ($nomor !== '' ? $this->sertifikatRepo->temukanDenganNomor($nomor) : null);

        return Inertia::render('Admin/DataInduk/Sertifikat/Scan', [
            'token' => $token,
            'nomor' => $nomor,
            'tokenVerifikasi' => $sertifikat?->verifikasi_token,
            'sertifikatId' => $sertifikat?->id,
            'preview' => $sertifikat !== null
                ? $this->layananSertifikat->dataTampilan($sertifikat)
                : null,
            'sertifikat' => $sertifikat !== null
                ? $this->layananSertifikat->dataVerifikasi($sertifikat)
                : null,
        ]);
    }

    public function cetak(Sertifikat $sertifikat): Response
    {
        return Inertia::render('Ujian/Sertifikat/Detail', [
            'sertifikat' => $this->layananSertifikat->dataTampilan($sertifikat),
            'backUrl' => route('admin.sertifikat.daftar'),
        ]);
    }

    public function store(SimpanSertifikatRequest $request): RedirectResponse
    {
        try {
            $sesi = $this->sesiRepo->findOrFail($request->validated()['sesi_ujian_id']);
            $this->terbitkanSertifikat->executeManual($sesi);
        } catch (PesanPenggunaException $exception) {
            return back()->withErrors(['sesi_ujian_id' => $exception->getMessage()]);
        }

        return back()->with('success', 'Sertifikat berhasil diterbitkan.');
    }

    public function cabut(CabutSertifikatRequest $request, Sertifikat $sertifikat): RedirectResponse
    {
        try {
            $this->cabutSertifikat->execute(
                $sertifikat->sesiUjian,
                $request->validated('alasan'),
                auth()->id(),
            );
        } catch (PesanPenggunaException $exception) {
            return back()->withErrors(['alasan' => $exception->getMessage()]);
        }

        return back()->with('success', 'Sertifikat berhasil dicabut.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function kandidatPenerbitanManual(): array
    {
        $pengguna = auth()->user();

        if (! $pengguna instanceof Pengguna || ! $this->identity->userHasPermission($pengguna, 'admin.sertifikat.simpan')) {
            return [];
        }

        return $this->sesiRepo->sesiLayakSertifikat(100)
            ->map(function (SesiUjian $sesi): array {
                $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;

                return [
                    'value' => $sesi->id,
                    'nama' => $sesi->pengguna->name,
                    'email' => $sesi->pengguna->email,
                    'nomor_identitas' => $sesi->pengguna->profilPeserta?->nomor_identitas,
                    'ujian' => $ujian?->judul,
                    'program_tes' => $ujian?->programTes?->nama,
                    'diserahkan_pada' => $sesi->diserahkan_pada?->toIso8601String(),
                    'skor_total' => $sesi->skor_total,
                    'skor_total_maksimum' => $sesi->skor_total_maksimum,
                    'sertifikat_error' => $sesi->sertifikat_error,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function filterData(array $validated): array
    {
        return [
            'q' => $validated['q'] ?? null,
            'f_status' => $validated['f_status'] ?? null,
            'f_program_tes_id' => $validated['f_program_tes_id'] ?? null,
            'f_ujian_id' => $validated['f_ujian_id'] ?? null,
            'sort' => $validated['sort'] ?? 'diterbitkan_pada',
            'dir' => $validated['dir'] ?? 'desc',
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function opsiProgramTes(): array
    {
        return $this->programTesRepo->semuaBerurutan()
            ->map(fn (ProgramTes $programTes): array => [
                'value' => $programTes->id,
                'label' => $programTes->nama,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function opsiUjian(): array
    {
        return $this->ujianRepo->semuaDenganProgramTes()
            ->map(fn (Ujian $ujian): array => [
                'value' => $ujian->id,
                'label' => $ujian->judul.' — '.$ujian->programTes->nama,
            ])
            ->values()
            ->all();
    }
}
