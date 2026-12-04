<?php

namespace App\Modules\Laporan\Controllers;

use App\Exports\LaporanSesiExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Laporan\FilterLaporanSesiRequest;
use App\Models\ProgramTes;
use App\Models\Ujian;
use App\Modules\DataInduk\Repositories\Contracts\ProgramTesRepositoryInterface;
use App\Modules\Laporan\Repositories\Contracts\LaporanRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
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
            'statuses' => $this->opsiStatus(),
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
            'status' => $validated['f_status'] ?? null,
            'tanggal_mulai' => $validated['f_tanggal_mulai'] ?? null,
            'tanggal_selesai' => $validated['f_tanggal_selesai'] ?? null,
            'sort' => $validated['sort'] ?? 'created_at',
            'dir' => $validated['dir'] ?? 'desc',
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function opsiProgramTes(): array
    {
        return $this->programTesRepo->semuaAktifBerurutan()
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
        return $this->ujianRepo->semuaAktifDenganProgramTes()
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
