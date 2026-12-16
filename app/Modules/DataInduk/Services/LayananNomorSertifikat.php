<?php

namespace App\Modules\DataInduk\Services;

use App\Models\ProgramTes;
use App\Modules\DataInduk\Repositories\Contracts\UrutanKodeRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class LayananNomorSertifikat
{
    private const UNIT = 'PB.UPY';

    public function __construct(
        private UrutanKodeRepositoryInterface $urutanRepo,
    ) {}

    public function buat(ProgramTes $programTes, Carbon $tanggal): string
    {
        $nomorUrut = $this->urutanRepo->nilaiBerikutnyaDenganBatas(
            'sertifikat:'.$tanggal->format('Y'),
            9999,
        );

        $program = Str::upper(Str::slug($programTes->nama, '-'));

        if ($program === '' || strlen($program) > 20) {
            $program = Str::upper(Str::slug((string) $programTes->kode, '-'));
        }

        $program = Str::limit($program, 20, '');

        if ($program === '') {
            $program = 'PROGRAM';
        }

        return sprintf(
            '%04d/%s/%s/%s/%s',
            $nomorUrut,
            $program,
            self::UNIT,
            $this->bulanRomawi($tanggal->month),
            $tanggal->format('Y'),
        );
    }

    private function bulanRomawi(int $bulan): string
    {
        return [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
        ][$bulan] ?? (string) $bulan;
    }
}
