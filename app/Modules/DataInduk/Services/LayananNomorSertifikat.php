<?php

namespace App\Modules\DataInduk\Services;

use App\Exceptions\PesanPenggunaException;
use App\Models\Pengaturan;
use App\Models\ProgramTes;
use App\Modules\DataInduk\Repositories\Contracts\UrutanKodeRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class LayananNomorSertifikat
{
    private const FORMAT_BAWAAN = '{nomor}/{program}-S1/PB.UPY/{bulan_romawi}/{tahun}';

    public function __construct(
        private UrutanKodeRepositoryInterface $urutanRepo,
    ) {}

    public function buat(ProgramTes $programTes, Carbon $tanggal): string
    {
        $format = (string) Pengaturan::ambil('certificate_number_format', self::FORMAT_BAWAAN);

        if (! str_contains($format, '{nomor}') || ! str_contains($format, '{tahun}')) {
            throw new PesanPenggunaException('Format nomor sertifikat wajib memakai placeholder {nomor} dan {tahun}.');
        }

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

        $nomor = str_replace(
            [
                '{nomor}',
                '{program}',
                '{kode_program}',
                '{tahun}',
                '{bulan}',
                '{bulan_romawi}',
            ],
            [
                str_pad((string) $nomorUrut, 4, '0', STR_PAD_LEFT),
                $program,
                $programTes->kode,
                $tanggal->format('Y'),
                $tanggal->format('m'),
                $this->bulanRomawi($tanggal->month),
            ],
            $format,
        );

        if (str_contains($nomor, '{') || str_contains($nomor, '}')) {
            throw new PesanPenggunaException('Format nomor sertifikat memakai placeholder yang tidak didukung.');
        }

        if (strlen($nomor) > 50) {
            throw new PesanPenggunaException('Nomor sertifikat melebihi 50 karakter.');
        }

        return $nomor;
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
