<?php

namespace App\Modules\PelaksanaanUjian\Services;

use App\Enums\StatusSertifikat;
use App\Enums\StatusSesi;
use App\Models\HasilPenilaian;
use App\Models\PendaftaranUjian;
use App\Models\ProgramTes;
use App\Models\SesiUjian;
use App\Models\Ujian;
use App\Modules\DataInduk\Repositories\Contracts\ProgramTesRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\PendaftaranUjian\Repositories\Contracts\PendaftaranUjianRepositoryInterface;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use Illuminate\Support\Collection;

class LayananNilaiOffline
{
    private const BATAS_INPUT_MASSAL = 100;

    public function __construct(
        private PendaftaranUjianRepositoryInterface $pendaftaranRepo,
        private ProgramTesRepositoryInterface $programTesRepo,
        private UjianRepositoryInterface $ujianRepo,
        private SesiUjianRepositoryInterface $sesiRepo,
        private LayananAturanPenilaian $layananAturan,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function dataDaftar(array $filters): array
    {
        $filters['program_tes_id'] = $filters['program_tes_id'] ?? $filters['f_program_tes_id'] ?? null;
        $filters['status_nilai'] = $filters['f_status_nilai'] ?? $filters['status_nilai'] ?? null;
        $filters['f_ujian_id'] = $filters['f_ujian_id'] ?? $filters['ujian_id'] ?? null;

        $programTes = $this->programTesRepo->semuaAktifBerurutan();
        $programTesTerpilih = $programTes->first(
            fn (ProgramTes $item): bool => $item->id === ($filters['program_tes_id'] ?? null),
        );

        if ($programTesTerpilih === null) {
            $jumlahPerProgramTes = $this->pendaftaranRepo->jumlahPesertaOfflinePerProgramTes();

            return [
                'pendaftaranUjian' => null,
                'filters' => [
                    'program_tes_id' => null,
                ],
                'ringkasanProgramTes' => $programTes->map(fn (ProgramTes $item): array => [
                    'id' => $item->id,
                    'kode' => $item->kode,
                    'nama' => $item->nama,
                    'jumlahPeserta' => (int) $jumlahPerProgramTes->get($item->id, 0),
                ])->values()->all(),
                'programTesTerpilih' => null,
                'programTesTerpilihId' => null,
                'ujian' => [],
            ];
        }

        $filters['program_tes_id'] = $programTesTerpilih->id;
        $perPage = (int) ($filters['per_page'] ?? 15);
        $paginator = $this->pendaftaranRepo->paginateNilaiOffline($filters, $perPage);
        $pendaftaranHalaman = collect($paginator->items());
        $sesiPerPendaftaran = $this->sesiUntukPendaftaran($pendaftaranHalaman);
        $snapshotCache = [];

        $paginator->through(function (PendaftaranUjian $pendaftaran) use ($sesiPerPendaftaran, &$snapshotCache): array {
            return $this->petakanPendaftaran($pendaftaran, $sesiPerPendaftaran, $snapshotCache);
        });

        return [
            'pendaftaranUjian' => $paginator,
            'filters' => [
                'q' => $filters['q'] ?? null,
                'status_nilai' => $filters['status_nilai'] ?? null,
                'f_ujian_id' => $filters['f_ujian_id'] ?? null,
                'program_tes_id' => $programTesTerpilih->id,
            ],
            'ringkasanProgramTes' => [],
            'programTesTerpilih' => $programTesTerpilih,
            'programTesTerpilihId' => $programTesTerpilih->id,
            'ujian' => $this->opsiUjian($programTesTerpilih->id),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function dataMassal(array $filters): array
    {
        $filters['program_tes_id'] = $filters['program_tes_id'] ?? $filters['f_program_tes_id'] ?? null;
        $filters['status_nilai'] = $filters['f_status_nilai'] ?? $filters['status_nilai'] ?? null;
        $filters['f_ujian_id'] = $filters['f_ujian_id'] ?? $filters['ujian_id'] ?? null;

        $programTes = $this->programTesRepo->find((string) ($filters['program_tes_id'] ?? ''));

        if ($programTes === null) {
            return [
                'programTesTerpilih' => null,
                'programTesTerpilihId' => null,
                'sections' => [],
                'totalMaksimum' => 0,
                'peserta' => [],
                'filters' => [],
                'ujian' => [],
                'totalTersedia' => 0,
                'terpotong' => false,
            ];
        }

        $filters['program_tes_id'] = $programTes->id;
        $paginator = $this->pendaftaranRepo->paginateNilaiOffline($filters, self::BATAS_INPUT_MASSAL);
        $pendaftaranHalaman = collect($paginator->items());
        $sesiPerPendaftaran = $this->sesiUntukPendaftaran($pendaftaranHalaman);
        $snapshotCache = [];

        $peserta = $pendaftaranHalaman
            ->map(function (PendaftaranUjian $pendaftaran) use ($sesiPerPendaftaran, &$snapshotCache): array {
                return $this->petakanPendaftaran($pendaftaran, $sesiPerPendaftaran, $snapshotCache);
            })
            ->filter(fn (array $baris): bool => $baris['bisa_dinilai'])
            ->values()
            ->all();

        $snapshotProgram = $this->layananAturan->snapshotProgram($programTes->id);
        $sections = $this->sectionsDariSnapshot($snapshotProgram);
        $totalMaksimum = (float) ($snapshotProgram['skala_total_maksimum'] ?? collect($sections)->sum('maksimum'));

        return [
            'programTesTerpilih' => $programTes,
            'programTesTerpilihId' => $programTes->id,
            'sections' => $sections,
            'totalMaksimum' => $totalMaksimum,
            'peserta' => $peserta,
            'filters' => [
                'q' => $filters['q'] ?? null,
                'status_nilai' => $filters['status_nilai'] ?? null,
                'f_ujian_id' => $filters['f_ujian_id'] ?? null,
                'program_tes_id' => $programTes->id,
            ],
            'ujian' => $this->opsiUjian($programTes->id),
            'totalTersedia' => $paginator->total(),
            'terpotong' => $paginator->hasMorePages(),
        ];
    }

    /**
     * @param  Collection<int, PendaftaranUjian>  $pendaftaran
     * @return Collection<string, SesiUjian>
     */
    private function sesiUntukPendaftaran(Collection $pendaftaran): Collection
    {
        return $this->sesiRepo->nilaiUntukSlotDanPengguna(
            $pendaftaran->pluck('slot_ujian_id')->filter()->unique()->values()->all(),
            $pendaftaran->pluck('pengguna_id')->filter()->unique()->values()->all(),
        )->keyBy(
            fn (SesiUjian $sesi): string => $sesi->slot_ujian_id.'|'.$sesi->pengguna_id,
        );
    }

    /**
     * @param  Collection<string, SesiUjian>  $sesiPerPendaftaran
     * @param  array<string, array<string, mixed>>  $snapshotCache
     * @return array<string, mixed>
     */
    private function petakanPendaftaran(
        PendaftaranUjian $pendaftaran,
        Collection $sesiPerPendaftaran,
        array &$snapshotCache,
    ): array {
        $ujian = $pendaftaran->slotUjian->periodeUjian->ujian;
        $programTesId = $ujian->program_tes_id;

        if (! array_key_exists($programTesId, $snapshotCache)) {
            $snapshotCache[$programTesId] = $this->layananAturan->snapshotProgram($programTesId);
        }

        $snapshot = $snapshotCache[$programTesId];
        $sections = $this->sectionsDariSnapshot($snapshot);
        $totalMaksimum = (float) ($snapshot['skala_total_maksimum'] ?? collect($sections)->sum('maksimum'));
        $sesi = $sesiPerPendaftaran->get($pendaftaran->slot_ujian_id.'|'.$pendaftaran->pengguna_id);
        $sections = $this->lampirkanNilaiTersimpan($sections, $sesi?->hasilPenilaian);
        $sertifikat = $sesi?->sertifikat;
        $sertifikatAktif = $sertifikat?->status === StatusSertifikat::AKTIF;
        $hasilDibatalkan = in_array($sesi?->status_tinjauan, ['ujian_ulang', 'dibatalkan', 'tidak_sah'], true);

        $bisaDinilai = $sections !== [] && ! $hasilDibatalkan && (
            $sesi === null
            || ($sesi->status === StatusSesi::SUBMITTED && ! $sertifikatAktif)
        );

        $alasanTidakBisa = null;

        if ($sections === []) {
            $alasanTidakBisa = 'Aturan penilaian program tes belum lengkap.';
        } elseif ($sesi !== null && $sesi->status !== StatusSesi::SUBMITTED) {
            $alasanTidakBisa = 'Sesi ujian peserta belum diselesaikan.';
        } elseif ($sertifikatAktif) {
            $alasanTidakBisa = 'Sertifikat sudah terbit. Cabut sertifikat untuk mengubah nilai.';
        } elseif ($hasilDibatalkan) {
            $alasanTidakBisa = 'Hasil ujian sudah dibatalkan atau menunggu ujian ulang.';
        }

        $pengguna = $pendaftaran->pengguna;
        $profil = $pengguna->profilPeserta;
        $slotUjian = $pendaftaran->slotUjian;

        return [
            'id' => $pendaftaran->id,
            'pengguna' => [
                'id' => $pengguna->id,
                'name' => $pengguna->name,
                'email' => $pengguna->email,
                'nomor_identitas' => $profil?->nomor_identitas,
                'jenis_peserta' => $profil?->jenis_peserta?->value,
            ],
            'ujian' => [
                'id' => $ujian->id,
                'judul' => $ujian->judul,
                'program_tes' => $ujian->programTes->nama,
                'pelaksanaan' => $ujian->pelaksanaan->value,
            ],
            'jadwal' => [
                'tanggal' => $slotUjian->tanggal->toDateString(),
                'waktu_mulai' => $slotUjian->waktu_mulai,
                'waktu_selesai' => $slotUjian->waktu_selesai,
            ],
            'sesi' => $sesi === null ? null : [
                'id' => $sesi->id,
                'status' => $sesi->status->value,
                'skor_total' => $sesi->skor_total !== null ? (float) $sesi->skor_total : null,
                'skor_total_maksimum' => $sesi->skor_total_maksimum !== null
                    ? (float) $sesi->skor_total_maksimum
                    : null,
                'lulus' => $sesi->lulus,
                'tingkat_cefr' => $sesi->tingkat_cefr,
                'label_tingkat' => $sesi->label_tingkat,
                'sertifikat_gagal_pada' => $sesi->sertifikat_gagal_pada?->toIso8601String(),
                'sertifikat_error' => $sesi->sertifikat_error,
            ],
            'sertifikat' => $sertifikat === null ? null : [
                'id' => $sertifikat->id,
                'nomor_sertifikat' => $sertifikat->nomor_sertifikat,
                'status' => $sertifikat->status->value,
            ],
            'sections' => $sections,
            'total_maksimum' => $totalMaksimum,
            'bisa_dinilai' => $bisaDinilai,
            'alasan_tidak_bisa' => $alasanTidakBisa,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<int, array{section_id: string, kode: string, nama: string, system_key: string|null, minimum: float, maksimum: float}>
     */
    private function sectionsDariSnapshot(array $snapshot): array
    {
        return collect($snapshot['aturan'] ?? [])
            ->filter(fn (mixed $aturan): bool => is_array($aturan) && filled($aturan['section_id'] ?? null))
            ->map(fn (array $aturan): array => [
                'section_id' => (string) $aturan['section_id'],
                'kode' => (string) ($aturan['kode_section'] ?? ''),
                'nama' => (string) ($aturan['nama_section'] ?? $aturan['kode_section'] ?? 'Section'),
                'system_key' => isset($aturan['system_key']) ? (string) $aturan['system_key'] : null,
                'minimum' => (float) ($aturan['skor_skala_minimum'] ?? 0),
                'maksimum' => (float) ($aturan['skor_skala_maksimum'] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{section_id: string, kode: string, nama: string, system_key: string|null, minimum: float, maksimum: float}>  $sections
     * @return array<int, array{section_id: string, kode: string, nama: string, system_key: string|null, minimum: float, maksimum: float, nilai: float|null}>
     */
    private function lampirkanNilaiTersimpan(array $sections, ?Collection $hasilPenilaian): array
    {
        $nilaiTersimpan = $hasilPenilaian === null
            ? collect()
            : $hasilPenilaian->keyBy('section_id')->map(
                fn (HasilPenilaian $hasil): float => (float) $hasil->skor_skala,
            );

        return array_map(fn (array $section): array => [
            ...$section,
            'nilai' => $nilaiTersimpan->get($section['section_id']),
        ], $sections);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function opsiUjian(string $programTesId): array
    {
        return $this->ujianRepo->semuaOfflineOfficialUntukProgramTes($programTesId)
            ->map(fn (Ujian $ujian): array => [
                'value' => $ujian->id,
                'label' => $ujian->judul,
            ])
            ->values()
            ->all();
    }
}
