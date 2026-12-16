<?php

namespace App\Modules\Laporan\Controllers;

use App\Enums\PelaksanaanUjian;
use App\Enums\StatusSesi;
use App\Exports\LaporanHasilExport;
use App\Exports\LaporanSesiExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Laporan\FilterLaporanSesiRequest;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\SesiUjian;
use App\Models\Ujian;
use App\Modules\DataInduk\Repositories\Contracts\ProgramTesRepositoryInterface;
use App\Modules\Laporan\Repositories\Contracts\LaporanRepositoryInterface;
use App\Modules\PelaksanaanUjian\Services\LayananHasilUjian;
use App\Modules\Penjadwalan\Repositories\Contracts\PenjadwalanRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanController extends Controller
{
    public function __construct(
        private LaporanRepositoryInterface $laporanRepo,
        private ProgramTesRepositoryInterface $programTesRepo,
        private UjianRepositoryInterface $ujianRepo,
        private PenjadwalanRepositoryInterface $penjadwalanRepo,
        private LayananHasilUjian $layananHasil,
    ) {}

    public function integritas(FilterLaporanSesiRequest $request): Response
    {
        $filter = $this->filterData($request->validated());
        $perPage = (int) ($request->validated()['per_page'] ?? 10);

        return Inertia::render('Admin/Laporan/LaporanSesi/index', [
            'sesiUjian' => $this->laporanRepo->paginateIntegritas($filter, $perPage),
            'filters' => $filter,
            'programTes' => $this->opsiProgramTes(),
            'ujian' => $this->opsiUjian(),
            'periodeUjian' => $this->opsiPeriodeUjian(),
            'statuses' => $this->opsiStatus(),
        ]);
    }

    public function hasil(FilterLaporanSesiRequest $request): Response
    {
        $filter = $this->filterData($request->validated());
        $filter['pelaksanaan'] ??= PelaksanaanUjian::ONLINE->value;
        $perPage = (int) ($request->validated()['per_page'] ?? 10);

        return Inertia::render('Admin/Laporan/RekapHasil/index', [
            'sesiUjian' => $this->laporanRepo->paginateHasil($filter, $perPage),
            'filters' => $filter,
            'programTes' => $this->opsiProgramTes(),
            'ujian' => $this->opsiUjian(),
            'periodeUjian' => $this->opsiPeriodeUjian(),
            'statuses' => $this->opsiStatus(),
        ]);
    }

    public function previewHasil(Request $request, SesiUjian $sesiUjian): Response|RedirectResponse
    {
        if ($sesiUjian->status !== StatusSesi::SUBMITTED || $sesiUjian->hasilTidakSah()) {
            $error = 'Hasil ujian belum tersedia.';

            if ($request->query() !== []) {
                return to_route('admin.laporan.hasil', $request->query())->with('error', $error);
            }

            if ($request->headers->has('referer')) {
                return back()->with('error', $error);
            }

            return to_route('admin.laporan.hasil')->with('error', $error);
        }

        return Inertia::render('Ujian/Hasil/index', [
            ...$this->layananHasil->data($sesiUjian),
            'backUrl' => route('admin.laporan.hasil'),
            'backLabel' => 'Rekap Hasil',
            'adminPreview' => true,
        ]);
    }

    public function ekspor(FilterLaporanSesiRequest $request): BinaryFileResponse
    {
        $filter = $this->filterData($request->validated());

        return Excel::download(
            new LaporanSesiExport($this->laporanRepo, $filter),
            'laporan-sesi-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    public function eksporHasil(FilterLaporanSesiRequest $request): BinaryFileResponse
    {
        $filter = $this->filterData($request->validated());
        $filter['pelaksanaan'] ??= PelaksanaanUjian::ONLINE->value;

        return Excel::download(
            new LaporanHasilExport($this->laporanRepo, $filter),
            'rekap-hasil-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function filterData(array $validated): array
    {
        return [
            'q' => $validated['q'] ?? null,
            'program_tes_id' => $validated['f_program_tes_id'] ?? null,
            'ujian_id' => $validated['f_ujian_id'] ?? null,
            'periode_ujian_id' => $validated['f_periode_ujian_id'] ?? null,
            'status' => $validated['f_status'] ?? null,
            'pelaksanaan' => $validated['pelaksanaan'] ?? $validated['f_pelaksanaan'] ?? null,
            'tanggal_mulai' => $validated['f_tanggal_mulai'] ?? null,
            'tanggal_selesai' => $validated['f_tanggal_selesai'] ?? null,
            'sort' => $validated['sort'] ?? null,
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

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function opsiPeriodeUjian(): array
    {
        return $this->penjadwalanRepo->semuaDenganUjian()
            ->map(fn (PeriodeUjian $periode): array => [
                'value' => $periode->id,
                'label' => $periode->judul.' — '.$periode->ujian->judul,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function opsiStatus(): array
    {
        return [
            ['value' => 'submitted', 'label' => 'Selesai'],
            ['value' => 'terminated', 'label' => 'Dihentikan'],
            ['value' => 'in_progress', 'label' => 'Berlangsung'],
            ['value' => 'pending', 'label' => 'Menunggu'],
        ];
    }
}
