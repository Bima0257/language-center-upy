<?php

namespace App\Modules\Pengawasan\Actions;

use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Enums\TipeNotifikasi;
use App\Models\PendaftaranUjian;
use App\Models\SesiUjian;
use App\Modules\DataInduk\Actions\CabutSertifikat;
use App\Modules\DataInduk\Actions\TerbitkanSertifikat;
use App\Modules\Notifikasi\Actions\KirimNotifikasi;
use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\PendaftaranUjian\Repositories\Contracts\PendaftaranUjianRepositoryInterface;
use App\Modules\Pengawasan\DTOs\DataKeputusanTinjauan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TinjauSesi
{
    public function __construct(
        private SesiUjianRepositoryInterface $sesiRepo,
        private PendaftaranUjianRepositoryInterface $pendaftaranRepo,
        private TerbitkanSertifikat $terbitkanSertifikat,
        private CabutSertifikat $cabutSertifikat,
        private KirimNotifikasi $kirimNotifikasi,
    ) {}

    public function execute(string $sesiId, DataKeputusanTinjauan $keputusan, bool $koreksi = false): void
    {
        DB::transaction(function () use ($sesiId, $keputusan, $koreksi): void {
            $sesi = $this->sesiRepo->temukanUntukUpdate($sesiId);
            $statusLama = $sesi->status_tinjauan;
            $catatanLama = $sesi->catatan_tinjauan;
            $catatan = $this->bersihkanCatatan($keputusan->catatan);

            $this->pastikanBolehDitinjau($sesi, $koreksi);

            if ($koreksi && $statusLama === 'tidak_sah' && $keputusan->status !== 'tidak_sah') {
                $this->batalkanPendaftaranUjianUlang($sesi, $keputusan->peninjauId);
            }

            $sesi = $this->sesiRepo->update($sesi->id, [
                'status_tinjauan' => $keputusan->status,
                'catatan_tinjauan' => $catatan,
                'peninjau_id' => $keputusan->peninjauId,
                'ditinjau_pada' => now(),
            ]);

            if ($keputusan->status === 'sah') {
                try {
                    $this->terbitkanSertifikat->execute($sesi);
                } catch (\Throwable $exception) {
                    $this->sesiRepo->update($sesi->id, [
                        'sertifikat_gagal_pada' => now(),
                        'sertifikat_error' => $exception->getMessage(),
                    ]);

                    Log::error('Gagal menerbitkan sertifikat setelah keputusan Valid.', [
                        'sesi_ujian_id' => $sesi->id,
                        'error' => $exception->getMessage(),
                    ]);
                }
            } else {
                $alasan = 'Hasil ujian dinyatakan tidak sah; peserta dapat mendaftar ujian ulang.';

                $this->cabutSertifikat->execute($sesi, $alasan, $keputusan->peninjauId);
            }

            activity()
                ->performedOn($sesi)
                ->withProperties([
                    'status_lama' => $statusLama,
                    'keputusan' => $keputusan->status,
                    'koreksi' => $koreksi,
                    'catatan_lama' => $catatanLama,
                    'catatan' => $catatan,
                    'peninjau_id' => $keputusan->peninjauId,
                ])
                ->log('review:'.$keputusan->status);

            $labelKeputusan = match ($keputusan->status) {
                'sah' => 'Valid',
                'tidak_sah' => 'Tidak Valid',
                default => $keputusan->status,
            };

            $pesan = "Keputusan tinjauan ujian Anda: {$labelKeputusan}.";

            if (filled($catatan)) {
                $pesan .= ' Catatan: '.Str::limit(strip_tags((string) $catatan), 500);
            }

            $versiTinjauan = $sesi->ditinjau_pada?->getTimestamp() ?? now()->getTimestamp();

            $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
                penggunaIds: [$sesi->pengguna_id],
                tipe: TipeNotifikasi::TINJAUAN_UJIAN_DIPERBARUI,
                judul: 'Tinjauan ujian diperbarui',
                pesan: $pesan,
                url: route('dasbor', absolute: false),
                data: ['sesi_ujian_id' => $sesi->id],
                kunci: "tinjauan:{$sesi->id}:{$keputusan->status}:{$versiTinjauan}",
            ));
        });
    }

    private function bersihkanCatatan(?string $catatan): ?string
    {
        if ($catatan === null) {
            return null;
        }

        $bersih = trim(strip_tags($catatan));
        $teks = (string) preg_replace(
            '/[\s\x{00A0}]+/u',
            '',
            html_entity_decode($bersih, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        );

        return $teks === '' ? null : Str::limit($bersih, 2000);
    }

    private function pastikanBolehDitinjau(SesiUjian $sesi, bool $koreksi): void
    {
        if ($sesi->slot_ujian_id === null) {
            throw ValidationException::withMessages([
                'status_tinjauan' => 'Hanya sesi ujian resmi yang dapat ditinjau.',
            ]);
        }

        if ($koreksi) {
            if ($sesi->ditinjau_pada === null) {
                throw ValidationException::withMessages([
                    'status_tinjauan' => 'Sesi ini belum memiliki keputusan tinjauan untuk dikoreksi.',
                ]);
            }

            return;
        }

        if (! $sesi->ditandai) {
            throw ValidationException::withMessages([
                'status_tinjauan' => 'Sesi ini tidak ditandai untuk tinjauan.',
            ]);
        }

        if (! in_array($sesi->status, [StatusSesi::SUBMITTED, StatusSesi::TERMINATED], true)) {
            throw ValidationException::withMessages([
                'status_tinjauan' => 'Hanya sesi yang sudah selesai atau dihentikan yang dapat ditinjau.',
            ]);
        }

        if ($sesi->ditinjau_pada !== null) {
            throw ValidationException::withMessages([
                'status_tinjauan' => 'Keputusan tinjauan sesi ini sudah dikunci. Gunakan koreksi admin bila perlu.',
            ]);
        }
    }

    private function batalkanPendaftaranUjianUlang(SesiUjian $sesi, ?string $adminId): void
    {
        $pendaftaranUlang = $this->pendaftaranRepo->retakeUntukSesi($sesi->id);

        foreach ($pendaftaranUlang as $pendaftaran) {
            if (! in_array($pendaftaran->status, [
                StatusPendaftaranUjian::PENDING,
                StatusPendaftaranUjian::APPROVED,
            ], true)) {
                continue;
            }

            if ($this->sesiRepo->sesiSudahDimulaiUntukSlot(
                $pendaftaran->slot_ujian_id,
                $pendaftaran->pengguna_id,
                $sesi->id,
            )) {
                throw ValidationException::withMessages([
                    'status_tinjauan' => 'Koreksi ditolak karena sesi ujian ulang sudah dimulai.',
                ]);
            }

            $this->batalkanPendaftaran($pendaftaran, $adminId);
        }
    }

    private function batalkanPendaftaran(PendaftaranUjian $pendaftaran, ?string $adminId): void
    {
        $this->pendaftaranRepo->perbarui($pendaftaran, [
            'status' => StatusPendaftaranUjian::CANCELLED,
            'catatan_admin' => 'Dibatalkan otomatis karena koreksi keputusan tinjauan.',
            'diproses_oleh_id' => $adminId,
            'diproses_pada' => now(),
        ]);

        activity()
            ->performedOn($pendaftaran)
            ->withProperties([
                'status' => StatusPendaftaranUjian::CANCELLED->value,
                'alasan' => 'Koreksi keputusan tinjauan',
                'diproses_oleh_id' => $adminId,
            ])
            ->log('Pendaftaran ujian ulang dibatalkan');
    }
}
