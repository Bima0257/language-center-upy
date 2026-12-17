<?php

namespace App\Modules\Laporan\Services;

use App\Models\SesiUjian;
use App\Models\Ujian;
use App\Modules\Cms\Services\LayananKontak;
use App\Modules\DataInduk\Repositories\Contracts\ProgramTesRepositoryInterface;
use App\Modules\DataInduk\Services\LayananSertifikat;
use App\Modules\Laporan\Repositories\Contracts\LaporanRepositoryInterface;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use App\Modules\Penjadwalan\Repositories\Contracts\PenjadwalanRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;

class LayananRekapHasilCetak
{
    private const LOGO_PATH = '/assets/image/brand/logo-upy.png';

    public function __construct(
        private LaporanRepositoryInterface $laporanRepo,
        private ProgramTesRepositoryInterface $programTesRepo,
        private UjianRepositoryInterface $ujianRepo,
        private PenjadwalanRepositoryInterface $penjadwalanRepo,
        private LayananKontak $layananKontak,
        private LayananSertifikat $layananSertifikat,
        private LayananAturanPenilaian $layananAturan,
    ) {}

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>
     */
    public function data(array $filter): array
    {
        $sesiList = $this->laporanRepo->ambilHasilUntukCetak($filter);
        $sections = $this->susunSections($sesiList);
        $rows = $this->susunBaris($sesiList, $sections);
        $metadata = $this->susunMetadata($filter, $sesiList);
        $institusi = $this->susunInstitusi();

        return [
            'meta' => [
                'judul' => 'LAPORAN REKAP HASIL UJIAN',
                'subjudul' => $this->susunSubjudul($metadata),
                'tanggal_cetak' => now()->locale('id')->translatedFormat('d F Y'),
                'jumlah_peserta' => count($rows),
            ],
            'metadata' => $metadata,
            'institusi' => $institusi,
            'sections' => $sections,
            'rows' => $rows,
            'ringkasan' => $this->susunRingkasan($rows, $sections, $filter, $sesiList),
            'kosong' => $rows === [],
        ];
    }

    /**
     * @param  Collection<int, SesiUjian>  $sesiList
     * @return array<int, array{key: string, label: string, urutan: int}>
     */
    private function susunSections(Collection $sesiList): array
    {
        $sections = [];

        foreach ($sesiList as $sesi) {
            foreach ($this->hasilPenilaianSesi($sesi) as $hasil) {
                if ($hasil->section === null) {
                    continue;
                }

                $label = trim((string) ($hasil->section->nama ?? '')) ?: 'Section';
                $key = $this->kunciSection($label, (string) $hasil->section->id);
                $urutan = (int) ($hasil->section->urutan ?? 999);

                if (! isset($sections[$key]) || $urutan < $sections[$key]['urutan']) {
                    $sections[$key] = [
                        'key' => $key,
                        'label' => $label,
                        'urutan' => $urutan,
                    ];
                }
            }

            $ujian = $this->ujianUntukSesi($sesi);
            $programTes = $ujian?->programTes;

            if ($programTes !== null) {
                foreach ($programTes->section as $section) {
                    $label = trim((string) ($section->nama ?? '')) ?: 'Section';
                    $key = $this->kunciSection($label, (string) $section->id);
                    $urutan = (int) ($section->urutan ?? 999);

                    if (! isset($sections[$key]) || $urutan < $sections[$key]['urutan']) {
                        $sections[$key] = [
                            'key' => $key,
                            'label' => $label,
                            'urutan' => $urutan,
                        ];
                    }
                }
            }
        }

        if ($sections === [] && $sesiList->contains(
            fn (SesiUjian $sesi): bool => $sesi->skor_menyimak !== null
                || $sesi->skor_membaca !== null,
        )) {
            $sections['listening'] = ['key' => 'listening', 'label' => 'Listening', 'urutan' => 1];
            $sections['reading'] = ['key' => 'reading', 'label' => 'Reading', 'urutan' => 2];
        }

        usort($sections, fn (array $a, array $b): int => [$a['urutan'], $a['label']] <=> [$b['urutan'], $b['label']]);

        return $sections;
    }

    /**
     * @param  Collection<int, SesiUjian>  $sesiList
     * @param  array<int, array{key: string, label: string, urutan: int}>  $sections
     * @return array<int, array<string, mixed>>
     */
    private function susunBaris(Collection $sesiList, array $sections): array
    {
        $rows = [];
        $nomor = 0;

        foreach ($sesiList as $sesi) {
            $nomor++;
            $tidakSah = $sesi->status_tinjauan === 'tidak_sah';
            $profil = $sesi->pengguna->profilPeserta;
            $ujian = $this->ujianUntukSesi($sesi);
            $hasilPerKunci = [];

            foreach ($this->hasilPenilaianSesi($sesi) as $hasil) {
                if ($hasil->section === null) {
                    continue;
                }

                $label = trim((string) ($hasil->section->nama ?? '')) ?: 'Section';
                $key = $this->kunciSection($label, (string) $hasil->section->id);
                $hasilPerKunci[$key] = $hasil->skor_skala !== null ? (float) $hasil->skor_skala : null;
            }

            $skorSection = [];

            foreach ($sections as $section) {
                $key = $section['key'];

                if ($tidakSah) {
                    $skorSection[$key] = null;

                    continue;
                }

                if (array_key_exists($key, $hasilPerKunci)) {
                    $skorSection[$key] = $hasilPerKunci[$key];

                    continue;
                }

                $skorSection[$key] = $this->skorLegacy($sesi, $section['label']);
            }

            $rows[] = [
                'no' => $nomor,
                'nim' => $profil?->nomor_identitas !== null ? (string) $profil->nomor_identitas : null,
                'nama' => $sesi->pengguna->name,
                'skor_section' => $skorSection,
                'total' => $tidakSah || $sesi->skor_total === null ? null : (float) $sesi->skor_total,
                'cefr' => $tidakSah ? null : $sesi->tingkat_cefr,
                'predikat' => $tidakSah ? null : $sesi->label_tingkat,
                'program_tes' => $ujian?->programTes?->nama,
            ];
        }

        return $rows;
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

        $namaUjian = null;

        if ($ujianFilter !== null) {
            $namaUjian = $ujianFilter->judul;
        } elseif ($sesiList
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

        $pelaksanaan = $filter['pelaksanaan'] ?? null;
        $modeUjian = match ($pelaksanaan) {
            'online' => 'Online',
            'offline' => 'Offline',
            default => 'Semua Mode',
        };

        return [
            'program_tes' => $namaProgram,
            'ujian' => $namaUjian,
            'periode' => $namaPeriode,
            'jumlah_peserta' => $sesiList->count(),
            'fakultas' => $fakultas->count() === 1 ? $fakultas->first() : 'Semua Fakultas',
            'program_studi' => $programStudi->count() === 1 ? $programStudi->first() : 'Semua Program Studi',
            'mode_ujian' => $modeUjian,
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
        $bagian = [];

        if (filled($metadata['ujian'] ?? null)) {
            $bagian[] = 'Ujian Resmi '.$metadata['ujian'];
        } elseif (filled($metadata['program_tes'] ?? null)) {
            $bagian[] = 'Ujian Resmi '.$metadata['program_tes'];
        } else {
            $bagian[] = 'Ujian Resmi';
        }

        if (filled($metadata['periode'] ?? null)) {
            $bagian[] = $metadata['periode'];
        }

        return implode(' • ', $bagian);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, array{key: string, label: string, urutan: int}>  $sections
     * @param  array<string, mixed>  $filter
     * @param  Collection<int, SesiUjian>  $sesiList
     * @return array<string, mixed>
     */
    private function susunRingkasan(array $rows, array $sections, array $filter, Collection $sesiList): array
    {
        $ringkasanSection = [];

        foreach ($sections as $section) {
            $nilai = collect($rows)
                ->map(fn (array $row): ?float => $this->angka($row['skor_section'][$section['key']] ?? null))
                ->filter(fn (?float $angka): bool => $angka !== null)
                ->values();

            $ringkasanSection[] = [
                'key' => $section['key'],
                'label' => $section['label'],
                'rata_rata' => $nilai->isNotEmpty() ? round((float) $nilai->avg(), 1) : null,
            ];
        }

        $nilaiTotal = collect($rows)
            ->map(fn (array $row): ?float => $this->angka($row['total'] ?? null))
            ->filter(fn (?float $angka): bool => $angka !== null)
            ->values();

        $rataRataTotal = $nilaiTotal->isNotEmpty() ? round((float) $nilaiTotal->avg(), 1) : null;
        $cefr = $this->cefrRingkasan($rataRataTotal, $filter, $sesiList, $rows);

        return [
            'section' => $ringkasanSection,
            'total' => [
                'label' => 'Rata-Rata Total Skor',
                'rata_rata' => $rataRataTotal,
            ],
            'cefr' => $cefr,
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     * @param  Collection<int, SesiUjian>  $sesiList
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{label: string, nilai: string|null}
     */
    private function cefrRingkasan(?float $rataRataTotal, array $filter, Collection $sesiList, array $rows): array
    {
        $programIds = collect([$filter['program_tes_id'] ?? null])
            ->filter(fn (mixed $id): bool => is_string($id) && $id !== '')
            ->values();

        if ($programIds->isEmpty()) {
            $programIds = $sesiList
                ->map(fn (SesiUjian $sesi): ?string => $this->ujianUntukSesi($sesi)?->program_tes_id)
                ->filter(fn (?string $id): bool => filled($id))
                ->unique()
                ->values();
        }

        if ($rataRataTotal !== null && $programIds->count() === 1) {
            try {
                $snapshot = $this->layananAturan->snapshotProgram((string) $programIds->first());
                $rentang = collect($snapshot['interpretasi'] ?? [])
                    ->first(fn (array $item): bool => $rataRataTotal >= (float) $item['skor_minimum']
                        && $rataRataTotal <= (float) $item['skor_maksimum']);

                if ($rentang !== null) {
                    return [
                        'label' => 'CEFR Berdasarkan Rata-Rata Skor',
                        'nilai' => filled($rentang['tingkat_cefr'] ?? null) ? (string) $rentang['tingkat_cefr'] : null,
                    ];
                }
            } catch (Throwable) {
                // Fallback ke CEFR terbanyak bila mapping tidak tersedia.
            }
        }

        $terbanyak = collect($rows)
            ->map(fn (array $row): ?string => filled($row['cefr'] ?? null) ? (string) $row['cefr'] : null)
            ->filter(fn (?string $cefr): bool => filled($cefr))
            ->countBy()
            ->sortDesc()
            ->keys()
            ->first();

        return [
            'label' => 'CEFR Terbanyak',
            'nilai' => $terbanyak !== null ? (string) $terbanyak : null,
        ];
    }

    /**
     * @return Collection<int, mixed>
     */
    private function hasilPenilaianSesi(SesiUjian $sesi): Collection
    {
        return $sesi->relationLoaded('hasilPenilaian')
            ? $sesi->hasilPenilaian
            : $sesi->hasilPenilaian()->with('section')->get();
    }

    private function skorLegacy(SesiUjian $sesi, string $labelSection): ?float
    {
        $label = strtolower($labelSection);

        if (str_contains($label, 'listening') || str_contains($label, 'menyimak') || str_contains($label, 'mendengar')) {
            return $sesi->skor_menyimak !== null ? (float) $sesi->skor_menyimak : null;
        }

        if (str_contains($label, 'reading') || str_contains($label, 'membaca')) {
            return $sesi->skor_membaca !== null ? (float) $sesi->skor_membaca : null;
        }

        return null;
    }

    private function ujianUntukSesi(SesiUjian $sesi): ?Ujian
    {
        return $sesi->ujian ?? $sesi->slotUjian?->periodeUjian?->ujian;
    }

    private function kunciSection(string $label, string $fallbackId): string
    {
        $slug = Str::slug($label, '_');

        return $slug !== '' ? $slug : 'section_'.$fallbackId;
    }

    private function angka(mixed $nilai): ?float
    {
        if ($nilai === null || $nilai === '' || ! is_numeric($nilai)) {
            return null;
        }

        return (float) $nilai;
    }
}
