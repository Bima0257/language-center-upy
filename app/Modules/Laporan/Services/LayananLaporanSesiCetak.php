<?php

namespace App\Modules\Laporan\Services;

use App\Models\SesiUjian;
use App\Models\Ujian;
use App\Modules\Cms\Services\LayananKontak;
use App\Modules\DataInduk\Repositories\Contracts\ProgramTesRepositoryInterface;
use App\Modules\DataInduk\Services\LayananSertifikat;
use App\Modules\Laporan\Repositories\Contracts\LaporanRepositoryInterface;
use App\Modules\Penjadwalan\Repositories\Contracts\PenjadwalanRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use Illuminate\Support\Collection;
use Throwable;

class LayananLaporanSesiCetak
{
    private const LOGO_PATH = '/assets/image/brand/logo-upy.png';

    public function __construct(
        private LaporanRepositoryInterface $laporanRepo,
        private ProgramTesRepositoryInterface $programTesRepo,
        private UjianRepositoryInterface $ujianRepo,
        private PenjadwalanRepositoryInterface $penjadwalanRepo,
        private LayananKontak $layananKontak,
        private LayananSertifikat $layananSertifikat,
    ) {}

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>
     */
    public function data(array $filter): array
    {
        $sesiList = $this->laporanRepo->ambilSesiUntukCetak($filter);
        $metadata = $this->susunMetadata($filter, $sesiList);
        $rows = $this->susunBaris($sesiList);
        $ringkasan = $this->susunRingkasan($rows, $sesiList);

        return [
            'meta' => [
                'judul' => 'LAPORAN SESI UJIAN',
                'subjudul' => $this->susunSubjudul($metadata),
                'tanggal_cetak' => now()->locale('id')->translatedFormat('d F Y'),
                'jumlah_peserta' => $metadata['jumlah_peserta'],
                'jumlah_sesi' => $metadata['jumlah_sesi'],
            ],
            'metadata' => $metadata,
            'institusi' => $this->susunInstitusi(),
            'rows' => $rows,
            'ringkasan' => $ringkasan,
            'kosong' => $rows === [],
        ];
    }

    /**
     * @param  Collection<int, SesiUjian>  $sesiList
     * @return array<int, array<string, mixed>>
     */
    private function susunBaris(Collection $sesiList): array
    {
        $rows = [];
        $nomor = 0;

        foreach ($sesiList as $sesi) {
            $nomor++;
            $ujian = $this->ujianUntukSesi($sesi);
            $programNama = $ujian !== null ? trim((string) $ujian->programTes->nama) : '';
            $judulUjian = $ujian !== null ? trim((string) $ujian->judul) : '';
            $labelUjian = trim(implode(' - ', array_filter([$programNama, $judulUjian])));
            $tidakSah = $sesi->status_tinjauan === 'tidak_sah';
            $profil = $sesi->pengguna->profilPeserta;
            $nim = $profil?->nomor_identitas;

            $rows[] = [
                'no' => $nomor,
                'nim' => $nim !== null ? (string) $nim : null,
                'nama' => $sesi->pengguna->name,
                'program_tes' => $programNama !== '' ? $programNama : null,
                'ujian' => $labelUjian !== '' ? $labelUjian : '-',
                'tanggal' => $sesi->created_at?->format('d/m/Y H:i') ?? '-',
                'status' => $sesi->status->value,
                'status_label' => $this->statusLabel($sesi->status->value),
                'status_tinjauan' => $sesi->status_tinjauan,
                'skor_total' => $tidakSah || $sesi->skor_total === null ? null : (float) $sesi->skor_total,
                'skor_total_maksimum' => $tidakSah || $sesi->skor_total_maksimum === null
                    ? null
                    : (float) $sesi->skor_total_maksimum,
                'jumlah_pelanggaran' => (int) $sesi->jumlah_pelanggaran,
                'lulus' => $tidakSah ? null : $sesi->lulus,
                'hasil_tidak_sah' => $tidakSah,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  Collection<int, SesiUjian>  $sesiList
     * @return array<string, mixed>
     */
    private function susunRingkasan(array $rows, Collection $sesiList): array
    {
        $jumlahSesi = count($rows);
        $jumlahPeserta = $this->jumlahPesertaUnik($sesiList);
        $totalPelanggaran = array_sum(array_map(
            fn (array $row): int => (int) ($row['jumlah_pelanggaran'] ?? 0),
            $rows,
        ));

        return [
            'jumlah_sesi' => $jumlahSesi,
            'jumlah_peserta' => $jumlahPeserta,
            'total_pelanggaran' => $totalPelanggaran,
            'rata_rata_pelanggaran' => $jumlahSesi > 0
                ? round($totalPelanggaran / $jumlahSesi, 1)
                : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     * @param  Collection<int, SesiUjian>  $sesiList
     * @return array<string, mixed>
     */
    private function susunMetadata(array $filter, Collection $sesiList): array
    {
        $programTesId = $filter['program_tes_id'] ?? null;
        $ujianId = $filter['ujian_id'] ?? null;
        $periodeId = $filter['periode_ujian_id'] ?? null;

        $programFilter = is_string($programTesId) ? $this->programTesRepo->find($programTesId) : null;
        $programNames = $sesiList
            ->map(fn (SesiUjian $sesi): ?string => $this->ujianUntukSesi($sesi)?->programTes?->nama)
            ->filter(fn (?string $nama): bool => filled($nama))
            ->unique()
            ->values();

        $namaProgram = 'Semua Program Tes';

        if ($programFilter !== null) {
            $namaProgram = $programFilter->nama;
        } elseif ($programNames->count() === 1) {
            $namaProgram = (string) $programNames->first();
        }

        $ujianFilter = null;

        if (is_string($ujianId) && $ujianId !== '') {
            try {
                $ujianFilter = $this->ujianRepo->temukanDenganProgramTes($ujianId);
            } catch (Throwable) {
                $ujianFilter = null;
            }
        }

        $periodeFilter = null;

        if (is_string($periodeId) && $periodeId !== '') {
            try {
                $periodeFilter = $this->penjadwalanRepo->findOrFail($periodeId);
            } catch (Throwable) {
                $periodeFilter = null;
            }
        }

        $periodeNames = $sesiList
            ->map(fn (SesiUjian $sesi): ?string => $sesi->slotUjian?->periodeUjian?->judul)
            ->filter(fn (?string $judul): bool => filled($judul))
            ->unique()
            ->values();

        $namaPeriode = 'Semua Periode';

        if ($periodeFilter !== null) {
            $namaPeriode = $periodeFilter->judul;
        } elseif ($periodeNames->count() === 1) {
            $namaPeriode = (string) $periodeNames->first();
        }

        $namaUjian = $ujianFilter?->judul;

        if ($namaUjian === null && $sesiList
            ->map(fn (SesiUjian $sesi): ?string => $this->ujianUntukSesi($sesi)?->judul)
            ->filter(fn (?string $judul): bool => filled($judul))
            ->unique()
            ->count() === 1) {
            $namaUjian = $this->ujianUntukSesi($sesiList->first())?->judul;
        }

        $fakultas = $sesiList
            ->map(fn (SesiUjian $sesi): ?string => $sesi->pengguna->profilPeserta?->fakultas?->nama)
            ->filter(fn (?string $nama): bool => filled($nama))
            ->unique()
            ->values();

        $programStudi = $sesiList
            ->map(fn (SesiUjian $sesi): ?string => $sesi->pengguna->profilPeserta?->programStudi?->nama)
            ->filter(fn (?string $nama): bool => filled($nama))
            ->unique()
            ->values();

        return [
            'program_tes' => $namaProgram,
            'ujian' => $namaUjian,
            'periode' => $namaPeriode,
            'jumlah_peserta' => $this->jumlahPesertaUnik($sesiList),
            'jumlah_sesi' => $sesiList->count(),
            'fakultas' => $fakultas->count() === 1 ? $fakultas->first() : 'Semua Fakultas',
            'program_studi' => $programStudi->count() === 1 ? $programStudi->first() : 'Semua Program Studi',
            'program_tes_id' => $programTesId,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function susunInstitusi(): array
    {
        $identitas = $this->layananSertifikat->identitasInstitusi();
        $kontak = $this->layananKontak->data();
        $website = null;

        foreach (($kontak['sosial_media'] ?? []) as $sosial) {
            if (strtolower((string) ($sosial['platform'] ?? '')) === 'website') {
                $website = filled($sosial['url'] ?? null) ? (string) $sosial['url'] : null;

                break;
            }
        }

        return [
            'nama' => 'UPY Language Center',
            'universitas' => 'Universitas PGRI Yogyakarta',
            'alamat' => filled($kontak['alamat'] ?? null) ? (string) $kontak['alamat'] : $identitas['alamat'],
            'telepon' => filled($kontak['telepon'] ?? null) ? (string) $kontak['telepon'] : null,
            'website' => $website,
            'kepala_nama' => $identitas['kepala_nama'],
            'kepala_nidn' => $identitas['kepala_nidn'],
            'logo_url' => self::LOGO_PATH,
            'kota' => 'Yogyakarta',
        ];
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function susunSubjudul(array $metadata): string
    {
        $bagian = [(string) ($metadata['program_tes'] ?? 'Semua Program Tes')];

        if (filled($metadata['periode'] ?? null)) {
            $bagian[] = (string) $metadata['periode'];
        }

        return implode(' • ', $bagian);
    }

    /**
     * @param  Collection<int, SesiUjian>  $sesiList
     */
    private function jumlahPesertaUnik(Collection $sesiList): int
    {
        return $sesiList
            ->map(fn (SesiUjian $sesi): string => $sesi->pengguna->id)
            ->filter()
            ->unique()
            ->count();
    }

    private function ujianUntukSesi(SesiUjian $sesi): ?Ujian
    {
        return $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'submitted' => 'Selesai',
            'terminated' => 'Dihentikan',
            'in_progress' => 'Berlangsung',
            'pending' => 'Menunggu',
            default => $status,
        };
    }
}
