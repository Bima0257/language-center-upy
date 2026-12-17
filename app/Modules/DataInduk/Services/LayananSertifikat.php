<?php

namespace App\Modules\DataInduk\Services;

use App\Enums\PelaksanaanUjian;
use App\Enums\StatusSertifikat;
use App\Models\Sertifikat;
use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;
use App\Modules\PendaftaranUjian\Repositories\Contracts\PendaftaranUjianRepositoryInterface;
use App\Services\LayananQrCode;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class LayananSertifikat
{
    private const KEPALA_NAMA = 'Rudha Widagsa, Ph.D.';

    private const KEPALA_NIDN = '0502018501';

    private const INSTITUTION_NAME = 'Language Center Universitas PGRI Yogyakarta';

    private const INSTITUTION_ADDRESS = 'Jl. PGRI I No. 117, Sonosewu, Bantul, D.I. Yogyakarta 55182';

    public function __construct(
        private SertifikatRepositoryInterface $sertifikatRepo,
        private PendaftaranUjianRepositoryInterface $pendaftaranRepo,
        private LayananQrCode $layananQrCode,
    ) {}

    public function daftarUntukPengguna(string $penggunaId, int $perPage = 12): LengthAwarePaginator
    {
        return $this->sertifikatRepo->paginateUntukPengguna($penggunaId, $perPage)
            ->through(fn (Sertifikat $sertifikat): array => $this->ringkasan($sertifikat));
    }

    /**
     * @return array{nama: string, alamat: string, kepala_nama: string, kepala_nidn: string}
     */
    public function identitasInstitusi(): array
    {
        return [
            'nama' => self::INSTITUTION_NAME,
            'alamat' => self::INSTITUTION_ADDRESS,
            'kepala_nama' => self::KEPALA_NAMA,
            'kepala_nidn' => self::KEPALA_NIDN,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function ringkasan(Sertifikat $sertifikat): array
    {
        $sesi = $sertifikat->sesiUjian;
        $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;
        $statusTampilan = $this->statusTampilan($sertifikat);

        return [
            'id' => $sertifikat->id,
            'nomor_sertifikat' => $sertifikat->nomor_sertifikat,
            'diterbitkan_pada' => $sertifikat->diterbitkan_pada->toIso8601String(),
            'berlaku_hingga' => $sertifikat->berlaku_hingga->toDateString(),
            'status' => $sertifikat->status->value,
            'status_tampilan' => $statusTampilan,
            'aktif' => $statusTampilan === 'aktif',
            'judul_ujian' => $ujian->judul ?? 'Ujian',
            'skor_total' => $sesi->skor_total !== null ? (float) $sesi->skor_total : null,
            'skor_total_maksimum' => $sesi->skor_total_maksimum !== null
                ? (float) $sesi->skor_total_maksimum
                : null,
            'alasan_pencabutan' => $sertifikat->alasan_pencabutan,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dataTampilan(Sertifikat $sertifikat): array
    {
        $sesi = $sertifikat->sesiUjian;
        $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;
        $profil = $sesi->pengguna->profilPeserta;
        $snapshotIdentitas = $sesi->snapshot_identitas;
        $namaPeserta = $snapshotIdentitas['nama'] ?? $sesi->pengguna->name;
        $nomorIdentitas = $snapshotIdentitas['nomor_identitas'] ?? $profil?->nomor_identitas;
        $statusTampilan = $this->statusTampilan($sertifikat);
        $qrDataUri = $this->layananQrCode->dataUri(
            route('sertifikat.verifikasi', [
                'token' => $sertifikat->verifikasi_token,
            ], absolute: true),
        );
        $pendaftaran = $sesi->slot_ujian_id !== null
            ? $this->pendaftaranRepo->temukanUntukSlotDanPengguna($sesi->slot_ujian_id, $sesi->pengguna_id)
            : null;
        $testMode = $ujian === null
            ? '-'
            : ($ujian->pelaksanaan === PelaksanaanUjian::OFFLINE ? 'Paper' : 'Online');

        return [
            'certificateNo' => $sertifikat->nomor_sertifikat,
            'issueDate' => $this->formatTanggal($sertifikat->diterbitkan_pada),
            'testTakerName' => $namaPeserta,
            'studentId' => $nomorIdentitas ?? '-',
            'listeningScore' => (float) $sesi->skor_menyimak,
            'readingScore' => (float) $sesi->skor_membaca,
            'totalScore' => $sesi->skor_total !== null ? (float) $sesi->skor_total : null,
            'cefrLevel' => $sesi->tingkat_cefr ?? '-',
            'cefrTitle' => $sesi->label_tingkat ?? '-',
            'cefrDescription' => $sesi->deskripsi_tingkat ?? '-',
            'testDate' => $this->formatTanggal(
                data_get($sesi, 'slotUjian.tanggal') ?? $sesi->diserahkan_pada,
            ),
            'validUntil' => $this->formatTanggal($sertifikat->berlaku_hingga),
            'studyProgram' => $snapshotIdentitas['program_studi'] ?? $profil?->programStudi?->nama,
            'faculty' => $snapshotIdentitas['fakultas'] ?? $profil?->fakultas?->nama,
            'testMode' => $testMode,
            'administrationDate' => $this->formatTanggal(
                data_get($pendaftaran, 'created_at') ?? $sesi->created_at ?? $sesi->dimulai_pada,
            ),
            'headName' => self::KEPALA_NAMA,
            'headNidn' => self::KEPALA_NIDN,
            'institutionName' => self::INSTITUTION_NAME,
            'institutionAddress' => self::INSTITUTION_ADDRESS,
            'qrDataUri' => $qrDataUri,
            'verificationToken' => $sertifikat->verifikasi_token,
            'judulUjian' => $ujian ? $ujian->judul : null,
            'status' => $sertifikat->status->value,
            'statusLabel' => $this->labelStatusTampilan($statusTampilan),
            'statusTampilan' => $statusTampilan,
            'aktif' => $statusTampilan === 'aktif',
            'kedaluwarsa' => $statusTampilan === 'kedaluwarsa',
            'dicabutPada' => $sertifikat->dicabut_pada?->toIso8601String(),
            'alasanPencabutan' => $sertifikat->alasan_pencabutan,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dataVerifikasi(Sertifikat $sertifikat): array
    {
        $sesi = $sertifikat->sesiUjian;
        $ujian = $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;
        $profil = $sesi->pengguna->profilPeserta;
        $snapshotIdentitas = $sesi->snapshot_identitas;
        $namaPeserta = $snapshotIdentitas['nama'] ?? $sesi->pengguna->name;
        $nomorIdentitas = $snapshotIdentitas['nomor_identitas'] ?? $profil?->nomor_identitas;
        $berlakuHingga = $sertifikat->berlaku_hingga;
        $statusTampilan = $this->statusTampilan($sertifikat);
        $aktif = $statusTampilan === 'aktif';

        return [
            'nomor_sertifikat' => $sertifikat->nomor_sertifikat,
            'nama' => $namaPeserta,
            'nomor_identitas' => $this->maskNomorIdentitas($nomorIdentitas),
            'ujian' => $ujian ? $ujian->judul : '-',
            'program_tes' => $ujian?->programTes?->nama,
            'tanggal_terbit' => $this->formatTanggal($sertifikat->diterbitkan_pada),
            'berlaku_hingga' => $this->formatTanggal($berlakuHingga),
            'status' => $statusTampilan,
            'aktif' => $aktif,
            'alasan_pencabutan' => $sertifikat->alasan_pencabutan,
            'dicabut_pada' => $sertifikat->dicabut_pada?->toIso8601String(),
            'skor_membaca' => $sesi->skor_membaca,
            'skor_menyimak' => $sesi->skor_menyimak,
            'skor_total' => $sesi->skor_total,
            'skor_total_maksimum' => $sesi->skor_total_maksimum,
            'tingkat_cefr' => $sesi->tingkat_cefr,
            'label_tingkat' => $sesi->label_tingkat,
            'lulus' => $sesi->lulus,
        ];
    }

    private function statusTampilan(Sertifikat $sertifikat): string
    {
        if ($sertifikat->status === StatusSertifikat::DICABUT) {
            return 'dicabut';
        }

        return $sertifikat->berlaku_hingga->gte(now()->startOfDay())
            ? 'aktif'
            : 'kedaluwarsa';
    }

    private function labelStatusTampilan(string $status): string
    {
        return match ($status) {
            'dicabut' => 'Dicabut',
            'kedaluwarsa' => 'Kedaluwarsa',
            default => 'Aktif',
        };
    }

    private function formatTanggal(mixed $tanggal): string
    {
        if ($tanggal === null) {
            return '-';
        }

        return Carbon::parse($tanggal)->format('d F Y');
    }

    private function maskNomorIdentitas(?string $nomor): ?string
    {
        if ($nomor === null || $nomor === '') {
            return null;
        }

        $panjang = strlen($nomor);

        if ($panjang <= 4) {
            return str_repeat('*', $panjang);
        }

        if ($panjang <= 8) {
            return substr($nomor, 0, 2)
                .str_repeat('*', $panjang - 4)
                .substr($nomor, -2);
        }

        return substr($nomor, 0, 4)
            .str_repeat('*', max(4, $panjang - 8))
            .substr($nomor, -4);
    }
}
