<?php

namespace App\Modules\PelaksanaanUjian\Actions;

use App\Enums\JenisSection;
use App\Exceptions\PesanPenggunaException;
use App\Models\SesiUjian;
use App\Modules\DataInduk\Actions\CabutSertifikat;
use App\Modules\DataInduk\Actions\TerbitkanSertifikat;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\Penilaian\Actions\HitungPenilaianSesi;
use App\Modules\Penilaian\DTOs\HasilPenilaianSesi;
use App\Modules\Penilaian\Repositories\Contracts\HasilPenilaianRepositoryInterface;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class HitungUlangHasilKarenaKoreksiKunci
{
    public function __construct(
        private SesiUjianRepositoryInterface $sesiRepo,
        private HitungPenilaianSesi $hitungPenilaian,
        private HasilPenilaianRepositoryInterface $hasilPenilaianRepo,
        private LayananAturanPenilaian $layananAturan,
        private TerbitkanSertifikat $terbitkanSertifikat,
        private CabutSertifikat $cabutSertifikat,
    ) {}

    public function execute(
        string $bankSoalId,
        string $soalId,
        string $kunciLama,
        string $kunciBaru,
        ?string $penggunaId = null,
    ): int {
        if ($kunciLama === $kunciBaru) {
            return 0;
        }

        $jumlah = 0;

        foreach ($this->sesiRepo->sesiTersubmitUntukBankSoal($bankSoalId) as $sesi) {
            $this->hitungUlangSesi($sesi, $bankSoalId, $soalId, $kunciLama, $kunciBaru, $penggunaId);
            $jumlah++;
        }

        return $jumlah;
    }

    private function hitungUlangSesi(
        SesiUjian $sesi,
        string $bankSoalId,
        string $soalId,
        string $kunciLama,
        string $kunciBaru,
        ?string $penggunaId,
    ): void {
        DB::transaction(function () use ($sesi, $bankSoalId, $soalId, $kunciLama, $kunciBaru, $penggunaId): void {
            $skorLama = $sesi->skor_total !== null ? (float) $sesi->skor_total : null;
            $lulusLama = $sesi->lulus;

            $snapshot = $this->snapshotUntukSesi($sesi);
            $hasil = $this->hitungPenilaian->execute($sesi, $snapshot);

            $this->hasilPenilaianRepo->gantiUntukSesi(
                $sesi->id,
                $this->barisHasilPenilaian($sesi->id, $hasil),
            );

            $skorMembaca = $hasil->skorUntukSystemKey(JenisSection::READING)
                ?? $hasil->skorUntukNamaSection('Reading')
                ?? $hasil->skorUntukNamaSection('Membaca')
                ?? 0.0;
            $skorMenyimak = $hasil->skorUntukSystemKey(JenisSection::LISTENING)
                ?? $hasil->skorUntukNamaSection('Listening')
                ?? $hasil->skorUntukNamaSection('Menyimak')
                ?? $hasil->skorUntukNamaSection('Mendengar')
                ?? 0.0;

            $sesiBaru = $this->sesiRepo->update($sesi->id, [
                'skor_membaca' => $skorMembaca,
                'skor_menyimak' => $skorMenyimak,
                'skor_total' => $hasil->total,
                'skor_total_maksimum' => $hasil->totalMaksimum,
                'lulus' => $hasil->lulus,
                'tingkat_cefr' => $hasil->tingkatCefr,
                'label_tingkat' => $hasil->labelTingkat,
                'deskripsi_tingkat' => $hasil->deskripsiTingkat,
            ]);

            if ($hasil->lulus) {
                try {
                    $this->terbitkanSertifikat->execute($sesiBaru, $hasil);
                } catch (\Throwable $exception) {
                    $this->sesiRepo->update($sesiBaru->id, [
                        'sertifikat_gagal_pada' => now(),
                        'sertifikat_error' => $exception->getMessage(),
                    ]);

                    Log::error('Gagal menerbitkan sertifikat setelah koreksi kunci jawaban.', [
                        'sesi_ujian_id' => $sesiBaru->id,
                        'error' => $exception->getMessage(),
                    ]);
                }
            } else {
                $this->cabutSertifikat->execute(
                    $sesiBaru,
                    'Hasil ujian diperbarui otomatis setelah koreksi kunci jawaban.',
                    $penggunaId,
                );
            }

            activity()
                ->performedOn($sesiBaru)
                ->event('updated')
                ->withProperties([
                    'alasan' => 'koreksi_kunci_jawaban',
                    'bank_soal_id' => $bankSoalId,
                    'soal_id' => $soalId,
                    'kunci_lama' => $kunciLama,
                    'kunci_baru' => $kunciBaru,
                    'skor_lama' => $skorLama,
                    'skor_baru' => $hasil->total,
                    'lulus_lama' => $lulusLama,
                    'lulus_baru' => $hasil->lulus,
                    'pengguna_id' => $penggunaId,
                ])
                ->log('hasil_ujian_dihitung_ulang');
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotUntukSesi(SesiUjian $sesi): array
    {
        $snapshot = $sesi->snapshot_penilaian;

        if (is_array($snapshot) && $snapshot !== []) {
            return $snapshot;
        }

        $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;
        $programTesId = $ujian?->program_tes_id;

        if ($programTesId === null) {
            throw new PesanPenggunaException('Program tes untuk penilaian tidak ditemukan.');
        }

        Log::warning('Sesi ujian tanpa snapshot penilaian saat koreksi kunci, memakai skema aktif.', [
            'sesi_ujian_id' => $sesi->id,
            'program_tes_id' => $programTesId,
        ]);

        return $this->layananAturan->snapshotProgram($programTesId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function barisHasilPenilaian(string $sesiId, HasilPenilaianSesi $hasil): array
    {
        $rows = [];

        foreach ($hasil->skorSection as $skor) {
            $rows[] = [
                'id' => (string) Str::uuid(),
                'sesi_ujian_id' => $sesiId,
                'section_id' => $skor->sectionId,
                'skema_penilaian_id' => $hasil->skemaPenilaianId,
                'jumlah_benar' => $skor->jumlahBenar,
                'jumlah_soal' => $skor->jumlahSoal,
                'skor_skala' => $skor->skorSkala,
                'rincian' => json_encode($skor->rincian),
            ];
        }

        return $rows;
    }
}
