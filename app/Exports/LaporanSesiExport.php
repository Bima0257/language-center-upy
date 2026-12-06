<?php

namespace App\Exports;

use App\Models\SesiUjian;
use App\Modules\Laporan\Repositories\Contracts\LaporanRepositoryInterface;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LaporanSesiExport implements FromQuery, WithColumnWidths, WithHeadings, WithMapping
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
        return $this->laporanRepo->queryIntegritas($this->filter);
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
            'Program Tes',
            'Ujian',
            'Tanggal Dibuat',
            'Status',
            'Status Tinjauan',
            'Skor',
            'Jumlah Pelanggaran',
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
        $status = $sesi->status;

        return [
            $this->nomor,
            $sesi->pengguna->name,
            $sesi->pengguna->email,
            data_get($ujian, 'programTes.nama', '-'),
            data_get($ujian, 'judul', '-'),
            $sesi->created_at?->format('d/m/Y H:i') ?? '-',
            $this->statusLabel($status),
            $this->tinjauanLabel($sesi->status_tinjauan),
            in_array($sesi->status_tinjauan, ['ujian_ulang', 'dibatalkan'], true)
                || $sesi->skor_total === null
                    ? '-'
                    : $sesi->skor_total.'/'.($sesi->skor_total_maksimum ?? '-'),
            $sesi->jumlah_pelanggaran,
            in_array($sesi->status_tinjauan, ['ujian_ulang', 'dibatalkan'], true)
                || $sesi->lulus === null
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
            'D' => 22,
            'E' => 34,
            'F' => 18,
            'G' => 15,
            'H' => 17,
            'I' => 14,
            'J' => 18,
            'K' => 14,
        ];
    }

    private function tinjauanLabel(?string $status): string
    {
        return match ($status) {
            'sah' => 'Sah',
            'ujian_ulang' => 'Ujian Ulang',
            'dibatalkan' => 'Dibatalkan',
            default => '-',
        };
    }

    private function statusLabel(mixed $status): string
    {
        $value = $status instanceof \BackedEnum ? $status->value : $status;

        return match ($value) {
            'submitted' => 'Selesai',
            'terminated' => 'Dihentikan',
            'in_progress' => 'Berlangsung',
            'pending' => 'Menunggu',
            default => (string) $value,
        };
    }
}
