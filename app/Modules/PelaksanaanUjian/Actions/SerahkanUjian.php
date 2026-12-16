<?php

namespace App\Modules\PelaksanaanUjian\Actions;

use App\Enums\AlasanSelesaiPart;
use App\Enums\JenisSection;
use App\Enums\StatusSesi;
use App\Enums\TipeNotifikasi;
use App\Exceptions\PesanPenggunaException;
use App\Models\SesiUjian;
use App\Modules\DataInduk\Actions\TerbitkanSertifikat;
use App\Modules\Notifikasi\Actions\KirimNotifikasi;
use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;
use App\Modules\PelaksanaanUjian\DTOs\HasilPenyerahan;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\JawabanRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiPartUjianRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\PelaksanaanUjian\Services\LayananPelaksanaanUjian;
use App\Modules\Penilaian\Actions\HitungPenilaianSesi;
use App\Modules\Penilaian\DTOs\HasilPenilaianSesi;
use App\Modules\Penilaian\Repositories\Contracts\HasilPenilaianRepositoryInterface;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SerahkanUjian
{
    public function __construct(
        private SesiUjianRepositoryInterface $sesiRepo,
        private SesiPartUjianRepositoryInterface $sesiPartRepo,
        private HitungPenilaianSesi $hitungPenilaian,
        private HasilPenilaianRepositoryInterface $hasilPenilaianRepo,
        private LayananAturanPenilaian $layananAturan,
        private TerbitkanSertifikat $terbitkanSertifikat,
        private KirimNotifikasi $kirimNotifikasi,
        private LayananPelaksanaanUjian $layananPelaksanaan,
        private JawabanRepositoryInterface $jawabanRepo,
    ) {}

    public function execute(
        string $sesiId,
        AlasanSelesaiPart $alasan = AlasanSelesaiPart::DISERAHKAN,
        bool $wajibSectionLengkap = true,
    ): HasilPenyerahan {
        [$sesi, $hasil, $skorMembaca, $skorMenyimak] = DB::transaction(function () use ($sesiId, $alasan, $wajibSectionLengkap): array {
            $sesi = $this->sesiRepo->temukanDenganJawabanUntukUpdate($sesiId);

            if (! $sesi || $sesi->status === StatusSesi::SUBMITTED) {
                throw new PesanPenggunaException('Ujian sudah disubmit sebelumnya.');
            }

            if ($sesi->status !== StatusSesi::IN_PROGRESS) {
                throw new PesanPenggunaException('Sesi ujian sudah tidak aktif dan tidak dapat dinilai.');
            }

            if ($wajibSectionLengkap) {
                if ($sesi->partUjianAktif === null) {
                    throw new PesanPenggunaException('Section aktif tidak ditemukan. Ujian tidak dapat diselesaikan.');
                }

                $soalIds = $this->layananPelaksanaan->idSoalUntukSectionAktif($sesi);
                $terjawab = $this->jawabanRepo->hitungTerjawab($sesiId, $soalIds);

                if ($terjawab < count($soalIds)) {
                    throw new PesanPenggunaException('Semua soal pada section ini harus terjawab sebelum menyelesaikan ujian.');
                }
            }

            $this->sesiPartRepo->selesaikanSemuaTerbuka($sesiId, $alasan, now());

            $snapshot = $this->snapshotUntukSesi($sesi);
            $hasil = $this->hitungPenilaian->execute($sesi, $snapshot);

            $this->hasilPenilaianRepo->buatBanyak($this->barisHasilPenilaian($sesiId, $hasil));

            $skorMembaca = $hasil->skorUntukSystemKey(JenisSection::READING)
                ?? $hasil->skorUntukNamaSection('Reading')
                ?? $hasil->skorUntukNamaSection('Membaca')
                ?? 0.0;
            $skorMenyimak = $hasil->skorUntukSystemKey(JenisSection::LISTENING)
                ?? $hasil->skorUntukNamaSection('Listening')
                ?? $hasil->skorUntukNamaSection('Menyimak')
                ?? $hasil->skorUntukNamaSection('Mendengar')
                ?? 0.0;

            $updates = [
                'status' => StatusSesi::SUBMITTED,
                'diserahkan_pada' => now(),
                'skema_penilaian_id' => $hasil->skemaPenilaianId,
                'snapshot_penilaian' => $snapshot,
                'skor_membaca' => $skorMembaca,
                'skor_menyimak' => $skorMenyimak,
                'skor_total' => $hasil->total,
                'skor_total_maksimum' => $hasil->totalMaksimum,
                'lulus' => $hasil->lulus,
                'tingkat_cefr' => $hasil->tingkatCefr,
                'label_tingkat' => $hasil->labelTingkat,
                'deskripsi_tingkat' => $hasil->deskripsiTingkat,
            ];

            $batasPelanggaran = $sesi->batasPelanggaranMaksimum();
            $sesiResmi = $sesi->slot_ujian_id !== null;
            $ditandai = $sesi->ditandai || ($sesiResmi && $sesi->jumlah_pelanggaran > $batasPelanggaran);

            if ($ditandai) {
                $updates['ditandai'] = true;
                $updates['alasan_penandaan'] = "Pelanggaran melebihi batas {$batasPelanggaran} strike.";
            }

            $this->sesiRepo->update($sesiId, $updates);

            if (! $ditandai) {
                try {
                    DB::transaction(fn () => $this->terbitkanSertifikat->execute($sesi, $hasil));
                } catch (\Throwable $exception) {
                    $this->sesiRepo->update($sesiId, [
                        'sertifikat_gagal_pada' => now(),
                        'sertifikat_error' => $exception->getMessage(),
                    ]);

                    Log::error('Gagal menerbitkan sertifikat otomatis.', [
                        'sesi_ujian_id' => $sesiId,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }

            return [$sesi, $hasil, $skorMembaca, $skorMenyimak];
        });

        activity()
            ->performedOn($sesi)
            ->withProperties([
                'skema_penilaian_id' => $hasil->skemaPenilaianId,
                'skor_membaca' => $skorMembaca,
                'skor_menyimak' => $skorMenyimak,
                'skor_total' => $hasil->total,
                'skor_total_maksimum' => $hasil->totalMaksimum,
                'lulus' => $hasil->lulus,
                'tingkat_cefr' => $hasil->tingkatCefr,
            ])
            ->log('exam_submitted');

        $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
            penggunaIds: [$sesi->pengguna_id],
            tipe: TipeNotifikasi::HASIL_UJIAN_TERSEDIA,
            judul: 'Hasil ujian tersedia',
            pesan: 'Ujian Anda telah selesai.',
            url: route('ujian.hasil', $sesiId, false),
            data: ['sesi_ujian_id' => $sesiId],
            kunci: "hasil-ujian:{$sesiId}",
        ));

        return new HasilPenyerahan(
            sesiId: $sesiId,
            skorMembaca: $skorMembaca,
            skorMenyimak: $skorMenyimak,
            skorTotal: $hasil->total,
            skorTotalMaksimum: $hasil->totalMaksimum,
            lulus: $hasil->lulus,
            tingkatCefr: $hasil->tingkatCefr,
            labelTingkat: $hasil->labelTingkat,
        );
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

        Log::warning('Sesi ujian tanpa snapshot penilaian, memakai skema aktif saat submit.', [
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
