<?php

namespace App\Modules\PelaksanaanUjian\Actions;

use App\Exceptions\PesanPenggunaException;
use App\Models\PendaftaranUjian;
use App\Modules\PelaksanaanUjian\DTOs\HasilSimpanNilaiOfflineMassal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SimpanNilaiOfflineMassal
{
    private const BATAS_PESERTA = 100;

    public function __construct(
        private SimpanNilaiOffline $simpanNilaiOffline,
    ) {}

    /**
     * @param  array<string, array<string, mixed>>  $nilaiPerPendaftaran
     */
    public function execute(array $nilaiPerPendaftaran): HasilSimpanNilaiOfflineMassal
    {
        $ids = array_keys($nilaiPerPendaftaran);

        if ($ids === []) {
            throw ValidationException::withMessages([
                'nilai' => 'Pilih minimal satu peserta untuk dinilai.',
            ]);
        }

        if (count($ids) > self::BATAS_PESERTA) {
            throw ValidationException::withMessages([
                'nilai' => 'Maksimal '.self::BATAS_PESERTA.' peserta per simpan massal.',
            ]);
        }

        $pendaftaranMap = PendaftaranUjian::query()
            ->with(['pengguna'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        if ($pendaftaranMap->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'nilai' => 'Terdapat data pendaftaran peserta yang tidak ditemukan.',
            ]);
        }

        return DB::transaction(function () use ($nilaiPerPendaftaran, $pendaftaranMap): HasilSimpanNilaiOfflineMassal {
            $lulus = 0;
            $tidakLulus = 0;
            $sertifikatGagal = [];

            foreach ($nilaiPerPendaftaran as $pendaftaranId => $nilaiSection) {
                $pendaftaran = $pendaftaranMap->get($pendaftaranId);

                if (! $pendaftaran instanceof PendaftaranUjian) {
                    throw ValidationException::withMessages([
                        'nilai' => 'Data pendaftaran peserta tidak ditemukan.',
                    ]);
                }

                $namaPeserta = (string) $pendaftaran->pengguna->name;

                try {
                    $hasil = $this->simpanNilaiOffline->execute($pendaftaran, $nilaiSection);
                } catch (PesanPenggunaException $exception) {
                    throw new PesanPenggunaException($namaPeserta.': '.$exception->getMessage());
                } catch (ValidationException $exception) {
                    $pesan = collect($exception->errors())->flatten()->first();

                    throw ValidationException::withMessages([
                        'nilai' => $namaPeserta.': '.($pesan ?: 'nilai tidak valid.'),
                    ]);
                }

                if ($hasil->sesi->lulus) {
                    $lulus++;
                } else {
                    $tidakLulus++;
                }

                if ($hasil->sertifikatError !== null) {
                    $sertifikatGagal[] = $namaPeserta.': '.$hasil->sertifikatError;
                }
            }

            return new HasilSimpanNilaiOfflineMassal(
                total: count($nilaiPerPendaftaran),
                lulus: $lulus,
                tidakLulus: $tidakLulus,
                sertifikatGagal: $sertifikatGagal,
            );
        });
    }
}
