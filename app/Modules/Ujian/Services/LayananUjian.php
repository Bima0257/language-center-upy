<?php

namespace App\Modules\Ujian\Services;

use App\Enums\LingkupUjian;
use App\Enums\ModeUjian;
use App\Enums\PelaksanaanUjian;
use App\Exceptions\PesanPenggunaException;
use App\Models\BankSoal;
use App\Models\PartSoal;
use App\Models\PartUjian;
use App\Models\ProgramStudi;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\Soal;
use App\Models\Ujian;
use App\Modules\DataInduk\Repositories\Contracts\PartSoalRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\ProgramStudiRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\ProgramTesRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\SectionRepositoryInterface;
use App\Modules\Penilaian\Services\LayananKesiapanPenilaian;
use App\Modules\Ujian\Repositories\Contracts\BankSoalRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\PartUjianRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\SoalRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Mews\Purifier\Facades\Purifier;

class LayananUjian
{
    public function __construct(
        private UjianRepositoryInterface $ujianRepo,
        private PartUjianRepositoryInterface $partRepo,
        private SoalRepositoryInterface $soalRepo,
        private BankSoalRepositoryInterface $bankSoalRepo,
        private ProgramTesRepositoryInterface $programTesRepo,
        private ProgramStudiRepositoryInterface $programStudiRepo,
        private SectionRepositoryInterface $sectionRepo,
        private PartSoalRepositoryInterface $partSoalRepo,
        private LayananKesiapanPenilaian $kesiapanPenilaian,
        private LayananAsetUjian $layananAset,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function dataDaftar(?string $programTesId = null, ?string $pelaksanaan = null): array
    {
        $programTes = $this->programTesRepo->semuaAktifBerurutan();
        $jumlahUjianPerProgramTes = $this->ujianRepo->jumlahPerProgramTes();
        $programTesTerpilih = $programTes->first(
            fn (ProgramTes $jenis): bool => $jenis->id === $programTesId,
        );
        $pelaksanaanTerpilih = PelaksanaanUjian::tryFrom((string) $pelaksanaan) ?? PelaksanaanUjian::ONLINE;

        if ($programTesTerpilih !== null) {
            $daftarUjian = $this->ujianRepo->semuaUntukDaftar(
                $programTesTerpilih->id,
                $pelaksanaanTerpilih,
            );
            $daftarUjian->each(function (Ujian $ujian): void {
                $ujian->setAttribute('total_durasi_section', $this->totalDurasiSection($ujian));
            });
        } else {
            $daftarUjian = new Collection;
        }

        return [
            'ujian' => $daftarUjian,
            'programTes' => $programTes,
            'pelaksanaanTerpilih' => $pelaksanaanTerpilih->value,
            'ringkasanProgramTes' => $programTes->map(fn (ProgramTes $jenis): array => [
                'id' => $jenis->id,
                'kode' => $jenis->kode,
                'nama' => $jenis->nama,
                'jumlahUjian' => (int) $jumlahUjianPerProgramTes->get($jenis->id, 0),
            ])->values()->all(),
            'programTesTerpilih' => $programTesTerpilih,
            'programTesTerpilihId' => $programTesTerpilih?->id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dataDemo(): array
    {
        return [
            'ujian' => $this->ujianRepo->semuaUntukDemo(),
        ];
    }

    public function memilikiSoal(Ujian $ujian): bool
    {
        return $this->ujianRepo->memilikiSoal($ujian);
    }

    public function temukanDenganRelasi(string $id): ?Ujian
    {
        return $this->ujianRepo->temukanDenganRelasi($id);
    }

    public function buatDenganPart(array $data): Ujian
    {
        $data = $this->bersihkanDeskripsi($data);
        $pelaksanaan = PelaksanaanUjian::tryFrom(
            (string) ($data['pelaksanaan'] ?? PelaksanaanUjian::ONLINE->value),
        ) ?? PelaksanaanUjian::ONLINE;
        $data['pelaksanaan'] = $pelaksanaan->value;
        $programStudiIds = $this->programStudiIdsDariData($data);

        if ($pelaksanaan === PelaksanaanUjian::OFFLINE
            && ($data['mode'] ?? null) === ModeUjian::TRYOUT->value) {
            throw ValidationException::withMessages([
                'pelaksanaan' => 'Try Out hanya dapat dilaksanakan secara online.',
            ]);
        }

        if ($pelaksanaan === PelaksanaanUjian::OFFLINE) {
            return DB::transaction(function () use ($data, $programStudiIds): Ujian {
                $this->pastikanProgramTesAktif($data['program_tes_id']);
                unset($data['bank_soal_id']);

                $ujian = $this->ujianRepo->create($data);
                $this->ujianRepo->sinkronkanProgramStudi($ujian, $programStudiIds);
                $this->catatUjianDibuat($ujian);

                return $ujian;
            });
        }

        $bank = $this->pastikanDataPembuatanUjian($data);

        return DB::transaction(function () use ($data, $bank, $programStudiIds) {
            $ujian = $this->ujianRepo->create($data);
            $this->ujianRepo->sinkronkanProgramStudi($ujian, $programStudiIds);
            $bankId = $data['bank_soal_id'];

            $urutan = 1;
            foreach ($this->sectionRepo->semuaAktifBerurutan($ujian->program_tes_id) as $section) {
                $hasSoal = $this->soalRepo->soalDenganSectionUntukProgramTes(
                    $section->id,
                    $ujian->program_tes_id,
                    $bankId,
                )->isNotEmpty();

                if (! $hasSoal) {
                    continue;
                }

                $part = $this->partRepo->create([
                    'ujian_id' => $ujian->id,
                    'bank_soal_id' => $bankId,
                    'section_id' => $section->id,
                    'judul' => "{$section->nama} — {$bank->nama}",
                    'urutan' => $urutan++,
                ]);

                foreach ($this->partSoalRepo->semuaAktifDenganBank($bankId) as $partSoal) {
                    if ($partSoal->section_id !== $section->id) {
                        continue;
                    }

                    $this->partRepo->perbaruiAtauBuatPivotPartSoal($part->id, $partSoal->id, $partSoal->urutan);
                }

                $this->lampirkanSoal($ujian, $part, $section);
            }

            $totalDurasiSection = $this->totalDurasiSection($ujian);

            if ($totalDurasiSection > 0) {
                $ujian->update(['durasi_menit' => $totalDurasiSection]);
            }

            $this->pastikanDurasiSectionValid($ujian);

            if (! $this->ujianRepo->memilikiSoal($ujian)) {
                throw ValidationException::withMessages([
                    'bank_soal_id' => $ujian->mode === ModeUjian::OFFICIAL
                        ? 'Ujian resmi harus memiliki minimal satu soal sebelum dibuat.'
                        : 'Bank soal belum memiliki soal yang dapat digunakan untuk ujian.',
                ]);
            }

            $this->catatUjianDibuat($ujian);

            return $ujian;
        });
    }

    private function catatUjianDibuat(Ujian $ujian): void
    {
        activity()
            ->performedOn($ujian)
            ->event('created')
            ->withProperties([
                'judul' => $ujian->judul,
                'program_tes_id' => $ujian->program_tes_id,
                'mode' => $ujian->mode->value,
                'pelaksanaan' => $ujian->pelaksanaan->value,
            ])
            ->log('Ujian dibuat');
    }

    private function pastikanProgramTesAktif(string $programTesId): void
    {
        $programTes = $this->programTesRepo->find($programTesId);

        if ($programTes === null || ! $programTes->aktif) {
            throw ValidationException::withMessages([
                'program_tes_id' => 'Program tes tidak aktif atau tidak ditemukan.',
            ]);
        }
    }

    public function sinkronkanPart(Ujian $ujian): int
    {
        if ($ujian->aktif) {
            throw ValidationException::withMessages([
                'ujian' => 'Ujian aktif tidak dapat disinkronkan ulang.',
            ]);
        }

        if ($this->ujianRepo->memilikiPeriodeUjian($ujian) || $this->ujianRepo->memilikiSesi($ujian)) {
            throw new PesanPenggunaException('Part ujian tidak dapat disinkronkan karena ujian sudah memiliki jadwal atau sesi.');
        }

        $partSaatIni = $this->partRepo->semuaUntukUjian($ujian);
        $bankId = $partSaatIni->first()?->bank_soal_id;

        if ($bankId === null) {
            return 0;
        }

        $bank = $this->bankSoalRepo->find($bankId);
        if ($bank === null) {
            return 0;
        }

        return DB::transaction(function () use ($ujian, $bank, $bankId, $partSaatIni): int {
            $urutan = $partSaatIni->max('urutan') ?? 0;
            $dibuat = 0;
            $partSoalAktif = $this->partSoalRepo->semuaAktifDenganBank($bankId);

            foreach ($this->sectionRepo->semuaAktifBerurutan($ujian->program_tes_id) as $section) {
                $part = $partSaatIni->firstWhere('section_id', $section->id);
                $soalTersedia = $this->soalRepo->soalDenganSectionUntukProgramTes(
                    $section->id,
                    $ujian->program_tes_id,
                    $bankId,
                );

                if ($soalTersedia->isEmpty()) {
                    continue;
                }

                if ($part === null) {
                    $part = $this->partRepo->create([
                        'ujian_id' => $ujian->id,
                        'bank_soal_id' => $bankId,
                        'section_id' => $section->id,
                        'judul' => "{$section->nama} — {$bank->nama}",
                        'urutan' => ++$urutan,
                    ]);

                    foreach ($partSoalAktif as $partSoal) {
                        if ($partSoal->section_id === $section->id) {
                            $this->partRepo->perbaruiAtauBuatPivotPartSoal($part->id, $partSoal->id, $partSoal->urutan);
                        }
                    }

                    $partSaatIni->push($part);
                    $dibuat++;
                }

                $this->lampirkanSoal($ujian, $part, $section);
            }

            return $dibuat;
        });
    }

    /**
     * @param  array<string>  $partSoalIds
     * @return array<string>
     */
    public function idPartSoalDalamUjianAktif(array $partSoalIds): array
    {
        return $this->partRepo->idPartSoalDalamUjianAktif($partSoalIds);
    }

    /**
     * @param  array<string>  $sectionIds
     * @return array<string>
     */
    public function idSectionDalamUjianAktif(array $sectionIds): array
    {
        return $this->partRepo->idSectionDalamUjianAktif($sectionIds);
    }

    public function adaUjianAktifUntukProgramTes(string $programTesId): bool
    {
        return $this->ujianRepo->adaAktifUntukProgramTes($programTesId);
    }

    public function adaUjianAktifUntukSection(string $sectionId): bool
    {
        return $this->idSectionDalamUjianAktif([$sectionId]) !== [];
    }

    /**
     * @param  Collection<int, PartSoal>  $partSoal
     */
    public function lampirkanPartSoalKeUjianNonaktif(Collection $partSoal): void
    {
        $this->partRepo->lampirkanPartSoalKeUjianNonaktif($partSoal);
    }

    /**
     * @param  array<string>  $partSoalIds
     */
    public function hapusPartSoalDariUjianNonaktif(array $partSoalIds): void
    {
        $this->partRepo->hapusPartSoalDalamUjianNonaktif($partSoalIds);
    }

    public function perbarui(Ujian $ujian, array $data): Ujian
    {
        $data = $this->bersihkanDeskripsi($data);
        $targetProgramTesId = $data['program_tes_id'];
        $programTes = $this->programTesRepo->find($targetProgramTesId);
        $programStudiIds = $this->programStudiIdsDariData($data);
        $pelaksanaanBaru = PelaksanaanUjian::tryFrom(
            (string) ($data['pelaksanaan'] ?? $ujian->pelaksanaan->value),
        ) ?? $ujian->pelaksanaan;
        $data['pelaksanaan'] = $pelaksanaanBaru->value;
        $offline = $pelaksanaanBaru === PelaksanaanUjian::OFFLINE;

        if ($programTes === null) {
            throw ValidationException::withMessages([
                'program_tes_id' => 'Program tes tidak ditemukan.',
            ]);
        }

        return DB::transaction(function () use (
            $ujian,
            $data,
            $targetProgramTesId,
            $programTes,
            $programStudiIds,
            $pelaksanaanBaru,
            $offline,
        ): Ujian {
            $ujian = $this->ujianRepo->temukanUntukUpdate($ujian->id);
            $sebelumnyaAktif = $ujian->aktif;

            if ($pelaksanaanBaru !== $ujian->pelaksanaan) {
                throw ValidationException::withMessages([
                    'pelaksanaan' => 'Pelaksanaan ujian tidak dapat diubah setelah ujian dibuat.',
                ]);
            }

            if ($targetProgramTesId !== $ujian->program_tes_id) {
                if ($ujian->aktif) {
                    throw ValidationException::withMessages([
                        'program_tes_id' => 'Program tes tidak dapat diubah saat ujian aktif. Nonaktifkan ujian terlebih dahulu.',
                    ]);
                }

                if (! $programTes->aktif) {
                    throw ValidationException::withMessages([
                        'program_tes_id' => 'Program tes tujuan harus aktif.',
                    ]);
                }

                if ($ujian->partUjian()->exists() || $ujian->periodeUjian()->exists()) {
                    throw ValidationException::withMessages([
                        'program_tes_id' => 'Program tes tidak dapat diubah setelah ujian memiliki part atau periode ujian.',
                    ]);
                }
            }

            $this->pastikanPerubahanTerkunciDiizinkan($ujian, $data, $programStudiIds);
            $this->pastikanProgramStudiValidUntukPerubahan($ujian, $programStudiIds);

            if (! $offline) {
                $totalDurasiSection = $this->totalDurasiSection($ujian);

                if ($totalDurasiSection > 0) {
                    $data['durasi_menit'] = $totalDurasiSection;
                }
            }

            $durasiBerubah = array_key_exists('durasi_menit', $data)
                && (int) $data['durasi_menit'] !== (int) $ujian->durasi_menit;

            if ($durasiBerubah && $this->ujianRepo->memilikiSesiAktif($ujian)) {
                throw ValidationException::withMessages([
                    'durasi_menit' => 'Durasi ujian tidak dapat diubah karena sudah memiliki sesi.',
                ]);
            }

            $modeBaru = ModeUjian::tryFrom((string) ($data['mode'] ?? $ujian->mode->value)) ?? $ujian->mode;
            $aktifBaru = (bool) ($data['aktif'] ?? $ujian->aktif);

            if ($modeBaru === ModeUjian::TRYOUT && $offline) {
                throw ValidationException::withMessages([
                    'pelaksanaan' => 'Try Out hanya dapat dilaksanakan secara online.',
                ]);
            }

            if ($ujian->aktif
                && ! $aktifBaru
                && ($this->ujianRepo->memilikiPeriodeUjian($ujian) || $this->ujianRepo->memilikiSesi($ujian))) {
                throw ValidationException::withMessages([
                    'aktif' => 'Ujian tidak dapat dinonaktifkan karena sudah memiliki jadwal, pendaftaran, atau sesi.',
                ]);
            }

            if ($aktifBaru
                && $modeBaru === ModeUjian::OFFICIAL
                && ! $offline
                && ! $this->ujianRepo->memilikiSoal($ujian)) {
                throw ValidationException::withMessages([
                    'aktif' => 'Ujian resmi harus memiliki minimal satu soal sebelum diaktifkan.',
                ]);
            }

            if ($aktifBaru && ! $sebelumnyaAktif) {
                $this->pastikanBankDanSectionAktifUntukUjian($ujian);
            }

            $ujian = $this->ujianRepo->update($ujian, $data);
            $this->ujianRepo->sinkronkanProgramStudi($ujian, $programStudiIds);

            if (! $offline) {
                $this->pastikanDurasiSectionValid($ujian);
            }

            if (! $offline && ! $sebelumnyaAktif && $ujian->aktif) {
                $this->kesiapanPenilaian->pastikanSiap($ujian);
            }

            activity()
                ->performedOn($ujian)
                ->event('updated')
                ->withProperties([
                    'changed_fields' => array_keys($data),
                    'judul' => $ujian->judul,
                    'program_tes_id' => $ujian->program_tes_id,
                    'pelaksanaan' => $ujian->pelaksanaan->value,
                ])
                ->log('Ujian diperbarui');

            return $ujian;
        });
    }

    public function hapus(Ujian $ujian): void
    {
        if ($this->ujianRepo->memilikiPeriodeUjian($ujian)) {
            throw new PesanPenggunaException('Ujian tidak bisa dihapus karena sudah memiliki jadwal.');
        }

        if ($this->ujianRepo->memilikiSesi($ujian)) {
            throw new PesanPenggunaException('Ujian tidak bisa dihapus karena sudah memiliki sesi.');
        }

        $this->ujianRepo->delete($ujian);

        activity()
            ->performedOn($ujian)
            ->event('deleted')
            ->withProperties([
                'judul' => $ujian->judul,
                'program_tes_id' => $ujian->program_tes_id,
            ])
            ->log('Ujian dihapus');
    }

    public function dataDetail(Ujian $ujian): array
    {
        if (! $ujian->aktif
            && ! $this->ujianRepo->memilikiPeriodeUjian($ujian)
            && ! $this->ujianRepo->memilikiSesi($ujian)) {
            $this->sinkronkanPart($ujian);
        }
        $ujian = $this->ujianRepo->temukanDenganRelasi($ujian->id);
        $partIds = $ujian->partUjian->pluck('id');

        return [
            'ujian' => $ujian,
            'ringkasanWaktu' => $this->ringkasanWaktu($ujian),
            'partSoal' => $this->partSoalRepo->semuaAktifBerurutan(),
            'soalPerPart' => $this->partRepo->soalDikelompokkanDenganPart($partIds),
            'partSoalPerPart' => $this->partRepo->partSoalDikelompokkanDenganPart($partIds),
            'susunanTerkunci' => $this->ujianRepo->memilikiPeriodeUjian($ujian)
                || $this->ujianRepo->memilikiSesi($ujian),
        ];
    }

    /**
     * @return array{totalDurasiMenit: int, totalDurasiSectionMenit: int, adaSectionTanpaDurasi: bool, sectionTanpaDurasi: array<int, string>, durasiValid: bool}
     */
    public function ringkasanWaktu(Ujian $ujian): array
    {
        $partUjian = $ujian->relationLoaded('partUjian')
            ? $ujian->partUjian
            : $this->partRepo->semuaUntukUjian($ujian);

        $totalDurasiSection = 0;
        $sectionTanpaDurasi = [];

        foreach ($partUjian as $part) {
            $section = $part->section;

            if ((int) $section->durasi_menit < 1) {
                $sectionTanpaDurasi[] = $section->nama;

                continue;
            }

            $totalDurasiSection += (int) $section->durasi_menit;
        }

        return [
            'totalDurasiMenit' => (int) $ujian->durasi_menit,
            'totalDurasiSectionMenit' => $totalDurasiSection,
            'adaSectionTanpaDurasi' => $sectionTanpaDurasi !== [],
            'sectionTanpaDurasi' => $sectionTanpaDurasi,
            'durasiValid' => $sectionTanpaDurasi === []
                && $totalDurasiSection <= (int) $ujian->durasi_menit,
        ];
    }

    private function totalDurasiSection(Ujian $ujian): int
    {
        $ujian->loadMissing('partUjian.section');

        return (int) $ujian->partUjian->sum(
            fn (PartUjian $part): int => (int) $part->section->durasi_menit,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function dataPratinjau(Ujian $ujian): array
    {
        $ujianDenganRelasi = $this->ujianRepo->temukanDenganRelasi($ujian->id);

        if ($ujianDenganRelasi === null) {
            throw (new ModelNotFoundException)->setModel(Ujian::class, [$ujian->id]);
        }

        $partUjian = $ujianDenganRelasi->partUjian;
        $soalPerPart = $this->partRepo->soalDikelompokkanDenganPart($partUjian->pluck('id'));
        $blocks = [];
        $nomorGlobal = 1;
        $semuaSoal = [];

        foreach ($partUjian as $part) {
            $kelompokSoal = [];
            $kunciBlokAktif = null;

            foreach ($soalPerPart->get($part->id, new Collection)->sortBy('urutan') as $barisSoal) {
                $soal = $barisSoal->soal;
                if ($soal === null) {
                    continue;
                }

                $semuaSoal[] = $soal;
                $partSoalId = (string) ($soal->part_soal_id ?? 'none');
                $kunciBlok = $partSoalId.'|'.($soal->materi_soal_id ?? 'none');

                if ($kunciBlok !== $kunciBlokAktif) {
                    $kunciBlokAktif = $kunciBlok;
                    $kelompokSoal[] = [
                        'partSoal' => $soal->partSoal,
                        'soal' => [],
                    ];
                }

                $kelompokSoal[array_key_last($kelompokSoal)]['soal'][] = $soal;
            }

            foreach ($kelompokSoal as $kelompok) {
                $soal = $kelompok['soal'];
                if ($soal === []) {
                    continue;
                }

                $partSoal = $kelompok['partSoal'];
                if ($partSoal === null) {
                    $namaPartSoal = 'Soal Standalone';
                    $petunjukPartSoal = null;
                } else {
                    $namaPartSoal = $partSoal->nama;
                    $petunjukPartSoal = $partSoal->petunjuk;
                }

                $blocks[] = [
                    'nomorMulai' => $nomorGlobal,
                    'jumlahSoal' => count($soal),
                    'materi' => $soal[0]->materiSoal?->url_audio !== null ? 'audio' : 'text',
                    'section' => [
                        'kode' => $part->section->kode,
                        'nama' => $part->section->nama,
                        'deskripsi' => $part->section->deskripsi,
                        'petunjuk_pengerjaan' => $part->section->petunjuk_pengerjaan,
                        'durasi_menit' => $part->section->durasi_menit,
                    ],
                    'partSoal' => [
                        'id' => $partSoal?->id,
                        'nama' => $namaPartSoal,
                        'petunjuk' => $petunjukPartSoal,
                    ],
                    'soal' => collect($soal)
                        ->values()
                        ->map(fn ($dataSoal, int $indeks): array => $this->petakanSoalPratinjau(
                            $dataSoal,
                            $nomorGlobal + $indeks,
                        ))
                        ->all(),
                ];

                $nomorGlobal += count($soal);
            }
        }

        $blocksCollection = collect($blocks);

        return [
            'sesiUjian' => [
                'id' => 0,
                'status' => 'preview',
                'pengguna' => ['name' => 'Pratinjau'],
            ],
            'overview' => [
                'judulUjian' => $ujianDenganRelasi->judul,
                'durasiMenit' => $ujianDenganRelasi->durasi_menit,
                'jumlahSoal' => $nomorGlobal - 1,
                'section' => $blocksCollection
                    ->groupBy('section.kode')
                    ->map(fn (SupportCollection $items): array => [
                        'kode' => $items->first()['section']['kode'],
                        'nama' => $items->first()['section']['nama'],
                        'materi' => $items->first()['materi'],
                        'durasi_menit' => $items->first()['section']['durasi_menit'],
                        'jumlahSoal' => $items->sum('jumlahSoal'),
                        'partSoal' => $items
                            ->groupBy(fn (array $block): string => (string) ($block['partSoal']['id'] ?? $block['partSoal']['nama']))
                            ->map(fn (SupportCollection $part): array => [
                                'id' => $part->first()['partSoal']['id'] ?? null,
                                'nama' => $part->first()['partSoal']['nama'],
                                'jumlahSoal' => $part->sum('jumlahSoal'),
                            ])
                            ->values()
                            ->all(),
                    ])
                    ->values()
                    ->all(),
            ],
            'blocks' => $blocks,
            'asetDemo' => $this->layananAset->dariSoal($semuaSoal, true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function petakanSoalPratinjau(Soal $soal, int $nomorGlobal): array
    {
        $materiSoal = $soal->materiSoal;
        $urlAudio = $materiSoal?->url_audio;
        $urlGambar = $materiSoal?->url_gambar;

        return [
            'id' => $soal->id,
            'teks_soal' => $soal->teks_soal,
            'pilihan_a' => $soal->pilihan_a,
            'pilihan_b' => $soal->pilihan_b,
            'pilihan_c' => $soal->pilihan_c,
            'pilihan_d' => $soal->pilihan_d,
            'urutan' => $soal->urutan,
            'nomor_global' => $nomorGlobal,
            'materiSoal' => $materiSoal === null ? null : [
                'id' => $materiSoal->id,
                'judul' => $materiSoal->judul,
                'isi_teks' => $materiSoal->isi_teks,
                'url_audio' => $urlAudio,
                'url_gambar' => $urlGambar,
                'memiliki_audio' => $urlAudio !== null,
                'memiliki_gambar' => $urlGambar !== null,
            ],
            'materi' => $urlAudio !== null ? 'audio' : 'text',
        ];
    }

    public function dataTambah(): array
    {
        return [
            'bankDenganSection' => $this->bankDenganSection(),
        ];
    }

    /**
     * @return array<int, array{section_id: string, label: string, durasi_menit: int, bankSoal: SupportCollection<int, BankSoal>}>
     */
    public function bankDenganSection(): array
    {
        $bankById = [];

        foreach ($this->bankSoalRepo->semuaAktifBerurutan() as $bank) {
            $bankById[$bank->id] = $bank;
        }

        $bankIdsPerSection = $this->soalRepo->bankIdsPerSection();
        $bankDenganSection = [];

        foreach ($this->sectionRepo->semuaAktifBerurutan() as $section) {
            $bankSoal = collect();

            foreach ($bankIdsPerSection[$section->id] ?? [] as $bankId) {
                if (isset($bankById[$bankId])) {
                    $bankSoal->push($bankById[$bankId]);
                }
            }

            $bankDenganSection[] = [
                'section_id' => $section->id,
                'label' => $section->nama,
                'durasi_menit' => (int) $section->durasi_menit,
                'bankSoal' => $bankSoal->sortBy('nama')->values(),
            ];
        }

        return $bankDenganSection;
    }

    public function bankSoalAktif(): Collection
    {
        return $this->bankSoalRepo->semuaAktifBerurutan();
    }

    public function lampirkanSoal(Ujian $ujian, PartUjian $part, Section $section): int
    {
        $soalTersedia = $this->soalRepo->soalDenganSectionUntukProgramTes($section->id, $ujian->program_tes_id, $part->bank_soal_id);

        $terpasang = array_fill_keys($this->partRepo->idSoalDalamPart($part->id), true);
        $nomor = $this->partRepo->urutanSoalBerikutnya($part->id);
        $dilampirkan = 0;

        foreach ($soalTersedia as $soal) {
            if (isset($terpasang[$soal->id])) {
                continue;
            }

            $this->partRepo->buatPivotSoal($part->id, $soal->id, $nomor++);
            $terpasang[$soal->id] = true;
            $dilampirkan++;
        }

        $this->partRepo->perbaruiJumlahSoal($part, $this->partRepo->jumlahSoalDalamPart($part->id));

        return $dilampirkan;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    private function programStudiIdsDariData(array &$data): array
    {
        $ids = $data['program_studi_ids'] ?? [];
        unset($data['program_studi_ids']);

        if (($data['lingkup'] ?? LingkupUjian::UMUM->value) === LingkupUjian::UMUM->value) {
            return [];
        }

        $programStudiIds = collect(is_array($ids) ? $ids : [])
            ->filter(fn ($id): bool => is_string($id) && $id !== '')
            ->unique()
            ->values()
            ->all();

        if ($programStudiIds === []) {
            throw ValidationException::withMessages([
                'program_studi_ids' => 'Pilih minimal satu program studi untuk lingkup prodi.',
            ]);
        }

        return $programStudiIds;
    }

    /**
     * @param  array<int, string>  $programStudiIds
     */
    private function pastikanProgramStudiValidUntukPerubahan(Ujian $ujian, array $programStudiIds): void
    {
        if ($programStudiIds === []) {
            return;
        }

        $prodiSaatIni = $ujian->programStudi->pluck('id')->all();

        $prodiBaruNonaktif = $this->programStudiRepo->semuaBerurutan()
            ->whereIn('id', array_diff($programStudiIds, $prodiSaatIni))
            ->filter(fn (ProgramStudi $programStudi): bool => ! $programStudi->aktif)
            ->pluck('id')
            ->all();

        if ($prodiBaruNonaktif !== []) {
            throw ValidationException::withMessages([
                'program_studi_ids' => 'Program studi nonaktif tidak dapat ditambahkan. Pilih program studi yang aktif.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $programStudiIds
     */
    private function pastikanPerubahanTerkunciDiizinkan(Ujian $ujian, array $data, array $programStudiIds): void
    {
        $modeBaru = (string) ($data['mode'] ?? $ujian->mode->value);
        $lingkupBaru = (string) ($data['lingkup'] ?? $ujian->lingkup->value);
        $prodiLama = $ujian->programStudi->pluck('id')->sort()->values()->all();
        $prodiBaru = collect($programStudiIds)->sort()->values()->all();

        $modeBerubah = $modeBaru !== $ujian->mode->value;
        $lingkupBerubah = $lingkupBaru !== $ujian->lingkup->value || $prodiLama !== $prodiBaru;

        if (! $modeBerubah && ! $lingkupBerubah) {
            return;
        }

        if ($this->ujianRepo->memilikiPeriodeUjian($ujian) || $this->ujianRepo->memilikiSesi($ujian)) {
            throw ValidationException::withMessages([
                $modeBerubah ? 'mode' : 'lingkup' => 'Mode atau lingkup ujian tidak dapat diubah setelah ujian memiliki jadwal atau sesi.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function bersihkanDeskripsi(array $data): array
    {
        if (! array_key_exists('deskripsi', $data)) {
            return $data;
        }

        $deskripsi = $data['deskripsi'];

        if (! is_string($deskripsi)) {
            $data['deskripsi'] = null;

            return $data;
        }

        $bersih = Purifier::clean($deskripsi);
        $teks = trim(html_entity_decode(strip_tags($bersih), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $data['deskripsi'] = $teks === '' ? null : $bersih;

        return $data;
    }

    private function pastikanBankDanSectionAktifUntukUjian(Ujian $ujian): void
    {
        $partUjian = $this->partRepo->semuaUntukUjian($ujian);
        $partUjian->loadMissing('bankSoal');

        foreach ($partUjian as $part) {
            if (! $part->bankSoal->aktif) {
                throw ValidationException::withMessages([
                    'aktif' => 'Ujian tidak dapat diaktifkan karena ada bank soal yang sudah nonaktif.',
                ]);
            }

            if (! $part->section->aktif) {
                throw ValidationException::withMessages([
                    'aktif' => 'Ujian tidak dapat diaktifkan karena ada section yang sudah nonaktif.',
                ]);
            }
        }
    }

    private function pastikanDurasiSectionValid(Ujian $ujian): void
    {
        $ujian->loadMissing('partUjian.section');
        $ringkasan = $this->ringkasanWaktu($ujian);

        if ($ringkasan['adaSectionTanpaDurasi']) {
            throw ValidationException::withMessages([
                'durasi_menit' => 'Section berikut belum memiliki durasi: '.implode(', ', $ringkasan['sectionTanpaDurasi']).'.',
            ]);
        }

        if ($ringkasan['totalDurasiSectionMenit'] > $ringkasan['totalDurasiMenit']) {
            throw ValidationException::withMessages([
                'durasi_menit' => "Durasi total ujian ({$ringkasan['totalDurasiMenit']} menit) lebih kecil dari total durasi section ({$ringkasan['totalDurasiSectionMenit']} menit).",
            ]);
        }
    }

    private function pastikanDataPembuatanUjian(array $data): BankSoal
    {
        $programTes = $this->programTesRepo->find($data['program_tes_id']);
        $bank = $this->bankSoalRepo->find($data['bank_soal_id']);

        if ($programTes === null || ! $programTes->aktif) {
            throw ValidationException::withMessages([
                'program_tes_id' => 'Program tes tidak aktif atau tidak ditemukan.',
            ]);
        }

        if ($bank === null || ! $bank->aktif) {
            throw ValidationException::withMessages([
                'bank_soal_id' => 'Bank soal tidak aktif atau tidak ditemukan.',
            ]);
        }

        if ($bank->program_tes_id !== $programTes->id) {
            throw ValidationException::withMessages([
                'bank_soal_id' => 'Bank soal harus berasal dari program tes yang dipilih.',
            ]);
        }

        return $bank;
    }
}
