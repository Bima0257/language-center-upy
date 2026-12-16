<?php

namespace App\Modules\PelaksanaanUjian\Actions;

use App\Enums\JenisSection;
use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSertifikat;
use App\Enums\StatusSesi;
use App\Enums\TipeNotifikasi;
use App\Exceptions\PesanPenggunaException;
use App\Models\PendaftaranUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use App\Modules\DataInduk\Actions\TerbitkanSertifikat;
use App\Modules\Notifikasi\Actions\KirimNotifikasi;
use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;
use App\Modules\PelaksanaanUjian\DTOs\HasilSimpanNilaiOffline;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\PendaftaranUjian\Repositories\Contracts\PendaftaranUjianRepositoryInterface;
use App\Modules\Penilaian\Actions\HitungPenilaianManual;
use App\Modules\Penilaian\DTOs\HasilPenilaianSesi;
use App\Modules\Penilaian\Repositories\Contracts\HasilPenilaianRepositoryInterface;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SimpanNilaiOffline
{
    public function __construct(
        private PendaftaranUjianRepositoryInterface $pendaftaranRepo,
        private SesiUjianRepositoryInterface $sesiRepo,
        private HasilPenilaianRepositoryInterface $hasilPenilaianRepo,
        private LayananAturanPenilaian $layananAturan,
        private HitungPenilaianManual $hitungPenilaianManual,
        private TerbitkanSertifikat $terbitkanSertifikat,
        private KirimNotifikasi $kirimNotifikasi,
    ) {}

    /**
     * @param  array<string, int|float|string|null>  $nilaiSection
     */
    public function execute(PendaftaranUjian $pendaftaran, array $nilaiSection): HasilSimpanNilaiOffline
    {
        return DB::transaction(function () use ($pendaftaran, $nilaiSection): HasilSimpanNilaiOffline {
            $pendaftaran = $this->pendaftaranRepo->temukanUntukUpdate($pendaftaran->id);
            $pendaftaran->loadMissing([
                'pengguna.profilPeserta.fakultas',
                'pengguna.profilPeserta.programStudi',
                'slotUjian.periodeUjian.ujian.programTes',
            ]);

            $this->pastikanBolehDinilai($pendaftaran);

            $slotUjian = $pendaftaran->slotUjian;
            $ujian = $slotUjian->periodeUjian->ujian;
            $waktuMulai = $slotUjian->tanggal->copy()->setTimeFromTimeString((string) $slotUjian->waktu_mulai);

            if ($waktuMulai->isFuture()) {
                throw new PesanPenggunaException('Nilai belum dapat diinput sebelum ujian dimulai.');
            }

            $sesiLama = $this->sesiRepo->sesiUntukSlotDanPenggunaUntukUpdate(
                $slotUjian->id,
                $pendaftaran->pengguna_id,
            );

            if ($sesiLama !== null) {
                if ($sesiLama->status !== StatusSesi::SUBMITTED) {
                    throw new PesanPenggunaException('Sesi ujian peserta belum diselesaikan.');
                }

                if (in_array($sesiLama->status_tinjauan, ['ujian_ulang', 'dibatalkan', 'tidak_sah'], true)) {
                    throw new PesanPenggunaException('Hasil ujian peserta sudah dibatalkan atau menunggu ujian ulang.');
                }

                if ($sesiLama->sertifikat?->status === StatusSertifikat::AKTIF) {
                    throw new PesanPenggunaException('Sertifikat peserta sudah terbit. Cabut sertifikat terlebih dahulu untuk mengubah nilai.');
                }
            }

            $snapshot = $this->layananAturan->snapshotProgram($ujian->program_tes_id);
            $hasil = $this->hitungPenilaianManual->execute($snapshot, $nilaiSection);
            $sesiBaru = $sesiLama === null;
            $dataSesi = $this->dataSesi(
                $pendaftaran,
                $ujian,
                $slotUjian,
                $snapshot,
                $hasil,
                $sesiLama?->snapshot_identitas,
            );

            $sesi = $sesiLama !== null
                ? $this->sesiRepo->update($sesiLama->id, $dataSesi)
                : $this->sesiRepo->create($dataSesi);

            $this->hasilPenilaianRepo->gantiUntukSesi(
                $sesi->id,
                $this->barisHasilPenilaian($sesi->id, $hasil),
            );

            $sertifikat = null;
            $sertifikatError = null;

            if ($hasil->lulus) {
                try {
                    $sertifikat = $this->terbitkanSertifikat->executeManual($sesi->fresh());
                } catch (\Throwable $exception) {
                    $sertifikatError = $exception->getMessage();

                    $this->sesiRepo->update($sesi->id, [
                        'sertifikat_gagal_pada' => now(),
                        'sertifikat_error' => $sertifikatError,
                    ]);

                    Log::error('Gagal menerbitkan sertifikat nilai offline.', [
                        'sesi_ujian_id' => $sesi->id,
                        'pendaftaran_ujian_id' => $pendaftaran->id,
                        'error' => $sertifikatError,
                    ]);
                }
            }

            if ($sesiBaru) {
                $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
                    penggunaIds: [$pendaftaran->pengguna_id],
                    tipe: TipeNotifikasi::HASIL_UJIAN_TERSEDIA,
                    judul: 'Hasil ujian tersedia',
                    pesan: "Nilai ujian {$ujian->judul} telah diinput.",
                    url: route('ujian.hasil', $sesi->id, false),
                    data: ['sesi_ujian_id' => $sesi->id],
                    kunci: "hasil-offline:{$sesi->id}",
                ));
            }

            activity()
                ->performedOn($sesi)
                ->withProperties([
                    'pendaftaran_ujian_id' => $pendaftaran->id,
                    'skor_total' => $hasil->total,
                    'lulus' => $hasil->lulus,
                    'tingkat_cefr' => $hasil->tingkatCefr,
                ])
                ->log('nilai_offline_disimpan');

            return new HasilSimpanNilaiOffline(
                sesi: $sesi->fresh(['sertifikat']),
                sertifikat: $sertifikat,
                sertifikatError: $sertifikatError,
            );
        });
    }

    private function pastikanBolehDinilai(PendaftaranUjian $pendaftaran): void
    {
        if ($pendaftaran->status !== StatusPendaftaranUjian::APPROVED) {
            throw new PesanPenggunaException('Hanya pendaftaran yang sudah disetujui yang dapat dinilai.');
        }

        $ujian = $pendaftaran->slotUjian->periodeUjian->ujian;

        if ($ujian->mode !== ModeUjian::OFFICIAL || ! $ujian->adalahOffline()) {
            throw new PesanPenggunaException('Input nilai manual hanya tersedia untuk ujian offline.');
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>|null  $snapshotIdentitas
     * @return array<string, mixed>
     */
    private function dataSesi(
        PendaftaranUjian $pendaftaran,
        Ujian $ujian,
        SlotUjian $slotUjian,
        array $snapshot,
        HasilPenilaianSesi $hasil,
        ?array $snapshotIdentitas = null,
    ): array {
        $mulai = $slotUjian->tanggal->copy()->setTimeFromTimeString((string) $slotUjian->waktu_mulai);
        $selesai = $slotUjian->tanggal->copy()->setTimeFromTimeString((string) $slotUjian->waktu_selesai);

        if ($selesai->lessThan($mulai)) {
            $selesai = $mulai->copy();
        }

        $skorMembaca = $hasil->skorUntukSystemKey(JenisSection::READING)
            ?? $hasil->skorUntukNamaSection('Reading')
            ?? $hasil->skorUntukNamaSection('Membaca')
            ?? 0.0;
        $skorMenyimak = $hasil->skorUntukSystemKey(JenisSection::LISTENING)
            ?? $hasil->skorUntukNamaSection('Listening')
            ?? $hasil->skorUntukNamaSection('Menyimak')
            ?? $hasil->skorUntukNamaSection('Mendengar')
            ?? 0.0;
        $skorBerbicara = $hasil->skorUntukSystemKey(JenisSection::SPEAKING)
            ?? $hasil->skorUntukNamaSection('Speaking')
            ?? $hasil->skorUntukNamaSection('Berbicara')
            ?? 0.0;
        $skorMenulis = $hasil->skorUntukSystemKey(JenisSection::WRITING)
            ?? $hasil->skorUntukNamaSection('Writing')
            ?? $hasil->skorUntukNamaSection('Menulis')
            ?? 0.0;

        return [
            'ujian_id' => $ujian->id,
            'slot_ujian_id' => $slotUjian->id,
            'pengguna_id' => $pendaftaran->pengguna_id,
            'status' => StatusSesi::SUBMITTED->value,
            'dimulai_pada' => $mulai,
            'diserahkan_pada' => $selesai,
            'keaktifan_terakhir_pada' => $selesai,
            'skema_penilaian_id' => $hasil->skemaPenilaianId,
            'snapshot_penilaian' => [...$snapshot, 'sumber' => 'manual_offline'],
            'snapshot_identitas' => $snapshotIdentitas ?? $this->snapshotIdentitas($pendaftaran),
            'skor_membaca' => $skorMembaca,
            'skor_menyimak' => $skorMenyimak,
            'skor_berbicara' => $skorBerbicara,
            'skor_menulis' => $skorMenulis,
            'skor_total' => $hasil->total,
            'skor_total_maksimum' => $hasil->totalMaksimum,
            'lulus' => $hasil->lulus,
            'tingkat_cefr' => $hasil->tingkatCefr,
            'label_tingkat' => $hasil->labelTingkat,
            'deskripsi_tingkat' => $hasil->deskripsiTingkat,
            'ditandai' => false,
            'alasan_penandaan' => null,
            'jumlah_pelanggaran' => 0,
            'batas_pelanggaran' => $ujian->programTes->batas_pelanggaran,
            'sertifikat_gagal_pada' => null,
            'sertifikat_error' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotIdentitas(PendaftaranUjian $pendaftaran): array
    {
        $pengguna = $pendaftaran->pengguna;
        $pengguna->loadMissing(
            'profilPeserta.fakultas',
            'profilPeserta.programStudi',
        );

        $profil = $pengguna->profilPeserta;

        return [
            'nama' => $pengguna->name,
            'jenis_peserta' => $profil?->jenis_peserta?->value,
            'nomor_identitas' => $profil?->nomor_identitas,
            'fakultas' => $profil?->fakultas?->nama,
            'program_studi' => $profil?->programStudi?->nama,
            'tahun_mulai' => $profil?->tahun_mulai,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function barisHasilPenilaian(string $sesiUjianId, HasilPenilaianSesi $hasil): array
    {
        $rows = [];

        foreach ($hasil->skorSection as $skor) {
            $rows[] = [
                'id' => (string) Str::uuid(),
                'sesi_ujian_id' => $sesiUjianId,
                'section_id' => $skor->sectionId,
                'skema_penilaian_id' => $hasil->skemaPenilaianId,
                'jumlah_benar' => 0,
                'jumlah_soal' => 0,
                'skor_skala' => $skor->skorSkala,
                'rincian' => json_encode(['manual' => true]),
            ];
        }

        return $rows;
    }
}
