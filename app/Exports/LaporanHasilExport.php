<?php

namespace App\Exports;

use App\Models\SesiUjian;
use App\Modules\Laporan\Repositories\Contracts\LaporanRepositoryInterface;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LaporanHasilExport implements FromQuery, WithColumnWidths, WithHeadings, WithMapping
{
    private int $nomor = 0;

    /**
     * @param  array<string, mixed>  $filter
     */
    public function __construct(
        private LaporanRepositoryInterface $laporanRepo,
        private array $filter,
    ) {}

    public function query(): EloquentBuilder
    {
        return $this->laporanRepo->queryHasil($this->filter);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'No',
            'Nama Peserta',
            'Email',
            'Ujian',
            'Tanggal Ujian',
            'Skor',
            'Tingkat CEFR',
            'Kelulusan',
        ];
    }

    /**
     * @param  SesiUjian  $sesi
     * @return array<int, mixed>
     */
    public function map(mixed $sesi): array
    {
        $this->nomor++;

        $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;
        $tidakSah = $sesi->status_tinjauan === 'tidak_sah';
        $labelUjian = trim(implode(' - ', array_filter([
            data_get($ujian, 'programTes.nama'),
            data_get($ujian, 'judul'),
        ], fn (mixed $nilai): bool => filled($nilai))));

        return [
            $this->nomor,
            $sesi->pengguna->name,
            $sesi->pengguna->email,
            $labelUjian !== '' ? $labelUjian : '-',
            $sesi->dimulai_pada?->format('d/m/Y H:i') ?? '-',
            $tidakSah || $sesi->skor_total === null
                ? '-'
                : $sesi->skor_total.'/'.($sesi->skor_total_maksimum ?? '-'),
            $sesi->tingkat_cefr ?: '-',
            $tidakSah || $sesi->lulus === null
                ? '-'
                : ($sesi->lulus ? 'Lulus' : 'Tidak Lulus'),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 26,
            'C' => 30,
            'D' => 48,
            'E' => 18,
            'F' => 14,
            'G' => 14,
            'H' => 14,
        ];
    }
}
