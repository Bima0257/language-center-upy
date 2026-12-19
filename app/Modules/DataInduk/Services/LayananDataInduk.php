<?php

namespace App\Modules\DataInduk\Services;

use App\Exceptions\PesanPenggunaException;
use App\Models\Fakultas;
use App\Models\InterpretasiSkor;
use App\Models\PartSoal;
use App\Models\ProgramStudi;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\Sertifikat;
use App\Modules\DataInduk\Repositories\Contracts\FakultasRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\InterpretasiSkorRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\PartSoalRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\ProgramStudiRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\ProgramTesRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\SectionRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\UrutanKodeRepositoryInterface;
use App\Modules\Pengguna\Repositories\Contracts\PenggunaRepositoryInterface;
use App\Modules\Penilaian\Repositories\Contracts\SkemaPenilaianRepositoryInterface;
use App\Modules\Penilaian\Services\LayananValidasiInterpretasiSkor;
use App\Modules\Ujian\Repositories\Contracts\BankSoalRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use App\Modules\Ujian\Services\LayananKebijakanMateriSoal;
use App\Modules\Ujian\Services\LayananUjian;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Mews\Purifier\Facades\Purifier;

class LayananDataInduk
{
    public function __construct(
        private ProgramTesRepositoryInterface $programTesRepo,
        private SectionRepositoryInterface $sectionRepo,
        private PartSoalRepositoryInterface $partSoalRepo,
        private FakultasRepositoryInterface $fakultasRepo,
        private ProgramStudiRepositoryInterface $programStudiRepo,
        private InterpretasiSkorRepositoryInterface $interpretasiSkorRepo,
        private SkemaPenilaianRepositoryInterface $skemaRepo,
        private SertifikatRepositoryInterface $sertifikatRepo,
        private UrutanKodeRepositoryInterface $urutanKodeRepo,
        private BankSoalRepositoryInterface $bankSoalRepo,
        private UjianRepositoryInterface $ujianRepo,
        private PenggunaRepositoryInterface $penggunaRepo,
        private LayananKebijakanMateriSoal $kebijakanMateri,
        private LayananUjian $layananUjian,
        private LayananValidasiInterpretasiSkor $validasiInterpretasi,
    ) {}

    // ===== Sections =====
    public function dataDaftarSection(): array
    {
        return [
            'programTes' => $this->programTesRepo->semuaDenganJumlahBankSoal(),
        ];
    }

    public function dataDaftarSectionPerProgramTes(ProgramTes $programTes): array
    {
        $section = $this->sectionRepo->semuaBerurutan($programTes->id);
        $sectionDalamUjianAktif = array_fill_keys(
            $this->layananUjian->idSectionDalamUjianAktif($section->pluck('id')->all()),
            true,
        );
        $section->each(fn (Section $item): mixed => $item->setAttribute(
            'dipakai_ujian_aktif',
            isset($sectionDalamUjianAktif[$item->id]),
        ));

        return [
            'programTes' => $programTes,
            'section' => $section,
            'kebijakanMateriSoal' => $this->kebijakanMateri->semuaUntukFrontend($programTes->id),
            'memilikiUjianAktif' => $this->layananUjian->adaUjianAktifUntukProgramTes($programTes->id),
        ];
    }

    public function buatSection(array $data): Section
    {
        return DB::transaction(function () use ($data): Section {
            $data = $this->bersihkanTeksOpsional($data);
            $bankSoalKonteksId = $data['bank_soal_konteks_id'] ?? null;
            unset($data['bank_soal_konteks_id']);
            $programTes = $this->programTesRepo->find($data['program_tes_id']);

            if ($programTes === null || ! $programTes->aktif) {
                throw new PesanPenggunaException('Program tes tidak aktif atau tidak ditemukan.');
            }

            $this->pastikanBankSoalKonteks($bankSoalKonteksId, null, $programTes->id);

            $ruangKode = 'section:'.$programTes->kode;
            $nomorKode = $this->urutanKodeRepo->nilaiBerikutnya($ruangKode);
            $data['kode'] = $programTes->kode.str_pad((string) $nomorKode, 3, '0', STR_PAD_LEFT);
            $data['urutan'] = $data['urutan'] ?? $this->sectionRepo->urutanBerikutnya($programTes->id);

            $dataSection = $data;
            unset($dataSection['ketentuan_materi'], $dataSection['aturan_media']);

            $section = $this->sectionRepo->create($dataSection);
            $this->simpanKebijakanJikaDikirim($section, $data);

            if (auth()->check()) {
                activity()
                    ->performedOn($section)
                    ->withProperties([
                        'program_tes_id' => $section->program_tes_id,
                        'kode' => $section->kode,
                        'nama' => $section->nama,
                        'policy_configured' => $section->kebijakanMateriSoal()->exists(),
                    ])
                    ->log('section_created');
            }

            return $section;
        });
    }

    public function perbaruiSection(Section $section, array $data): void
    {
        $data = $this->bersihkanTeksOpsional($data);

        DB::transaction(function () use ($section, $data): void {
            $bankSoalKonteksId = $data['bank_soal_konteks_id'] ?? null;
            unset($data['bank_soal_konteks_id']);
            $this->pastikanBankSoalKonteks($bankSoalKonteksId, null, $section->program_tes_id);

            if ($section->aktif
                && array_key_exists('aktif', $data)
                && ! $data['aktif']
                && ($section->partSoal()->exists() || $section->soal()->exists())) {
                throw ValidationException::withMessages([
                    'aktif' => 'Section tidak dapat dinonaktifkan karena masih memiliki part soal atau soal.',
                ]);
            }

            if ($section->aktif
                && array_key_exists('aktif', $data)
                && ! $data['aktif']
                && $this->sectionMemilikiAturanPenilaian($section)) {
                throw ValidationException::withMessages([
                    'aktif' => 'Section tidak dapat dinonaktifkan karena masih memiliki aturan penilaian.',
                ]);
            }

            $dataSection = $data;
            unset($dataSection['ketentuan_materi'], $dataSection['aturan_media']);

            $this->sectionRepo->update($section, $dataSection);
            $this->simpanKebijakanJikaDikirim($section, $data);

            if (auth()->check()) {
                activity()
                    ->performedOn($section)
                    ->withProperties([
                        'changed_fields' => array_keys($data),
                    ])
                    ->log('section_updated');
            }
        });
    }

    public function hapusSection(Section $section, ?string $bankSoalKonteksId = null): void
    {
        DB::transaction(function () use ($section, $bankSoalKonteksId): void {
            $this->pastikanBankSoalKonteks($bankSoalKonteksId, null, $section->program_tes_id);

            $memilikiAturanPenilaian = $this->sectionMemilikiAturanPenilaian($section);

            if ($section->partSoal()->exists()
                || $section->soal()->exists()
                || $section->partUjian()->exists()
                || $memilikiAturanPenilaian) {
                throw new PesanPenggunaException('Section tidak bisa dihapus karena masih digunakan di part soal, soal, atau section ujian.');
            }

            $this->kebijakanMateri->hapusUntukSection($section->id);

            if (auth()->check()) {
                activity()
                    ->performedOn($section)
                    ->withProperties([
                        'program_tes_id' => $section->program_tes_id,
                        'kode' => $section->kode,
                        'nama' => $section->nama,
                    ])
                    ->log('section_deleted');
            }

            $this->sectionRepo->delete($section);
        });
    }

    /**
     * Terima daftar id section dalam urutan baru; order dihitung ulang berdasarkan posisi.
     *
     * @param  array<string>  $ids
     */
    public function susunUlangSection(array $ids, string $programTesId): void
    {
        if ($this->layananUjian->adaUjianAktifUntukProgramTes($programTesId)) {
            throw ValidationException::withMessages([
                'section' => 'Urutan section tidak dapat diubah karena program tes dipakai ujian aktif.',
            ]);
        }

        DB::transaction(function () use ($ids, $programTesId): void {
            $ids = array_values($ids);
            $section = $this->sectionRepo->semuaBerurutan($programTesId);
            $idsDiminta = collect($ids)->sort()->values()->all();
            $idsTersedia = $section->pluck('id')->sort()->values()->all();

            if ($idsDiminta !== $idsTersedia) {
                throw ValidationException::withMessages([
                    'section' => 'Daftar section harus lengkap dan berasal dari program tes yang dipilih.',
                ]);
            }

            $sectionById = $section->keyBy('id');

            // Clear current positions first so swapping two positions cannot hit the unique index.
            foreach ($ids as $index => $id) {
                $this->sectionRepo->update($sectionById[$id], ['urutan' => -($index + 1)]);
            }

            foreach ($ids as $index => $id) {
                $this->sectionRepo->update($sectionById[$id], ['urutan' => $index + 1]);
            }

            $programTes = $this->programTesRepo->find($programTesId);
            if ($programTes !== null && auth()->check()) {
                activity()
                    ->performedOn($programTes)
                    ->withProperties([
                        'section' => $ids,
                    ])
                    ->log('section_reordered');
            }
        });
    }

    // ===== Exam Types =====
    public function dataDaftarProgramTes(): array
    {
        return [
            'programTes' => $this->programTesRepo->semuaDenganJumlahBankSoal(),
        ];
    }

    public function buatProgramTes(array $data): ProgramTes
    {
        return DB::transaction(function () use ($data): ProgramTes {
            $data = $this->bersihkanTeksOpsional($data);
            $data['kode'] = str_pad((string) $this->urutanKodeRepo->nilaiBerikutnya('program_tes'), 3, '0', STR_PAD_LEFT);
            $programTes = $this->programTesRepo->create($data);

            $this->urutanKodeRepo->pastikanRuang('section:'.$programTes->kode);

            if (auth()->check()) {
                activity()
                    ->performedOn($programTes)
                    ->withProperties([
                        'kode' => $programTes->kode,
                        'nama' => $programTes->nama,
                    ])
                    ->log('program_tes_created');
            }

            return $programTes;
        });
    }

    public function perbaruiProgramTes(ProgramTes $programTes, array $data): void
    {
        if ($this->layananUjian->adaUjianAktifUntukProgramTes($programTes->id)) {
            throw ValidationException::withMessages([
                'nama' => 'Program tes tidak dapat diubah karena dipakai ujian aktif.',
            ]);
        }

        $this->programTesRepo->update($programTes, $this->bersihkanTeksOpsional($data));

        if (auth()->check()) {
            activity()
                ->performedOn($programTes)
                ->withProperties([
                    'changed_fields' => array_keys($data),
                ])
                ->log('program_tes_updated');
        }
    }

    public function hapusProgramTes(ProgramTes $programTes): void
    {
        if ($programTes->bankSoal()->exists()
            || $programTes->section()->exists()
            || $programTes->ujian()->exists()
            || $programTes->aturanPenilaian()->exists()
            || $programTes->interpretasiSkor()->exists()) {
            throw new PesanPenggunaException('Program tes tidak bisa dihapus karena masih digunakan konfigurasi ujian.');
        }

        DB::transaction(function () use ($programTes): void {
            $programTes->skemaPenilaian()->delete();
            $this->programTesRepo->delete($programTes);

            if (auth()->check()) {
                activity()
                    ->performedOn($programTes)
                    ->withProperties([
                        'kode' => $programTes->kode,
                        'nama' => $programTes->nama,
                    ])
                    ->log('program_tes_deleted');
            }
        });
    }

    public function dataDaftarPartSoal(?string $bankSoalId = null, ?string $programTesId = null): array
    {
        $bankSoalTerpilih = $bankSoalId !== null ? $this->bankSoalRepo->find($bankSoalId) : null;
        $programTesId = $bankSoalTerpilih !== null ? $bankSoalTerpilih->program_tes_id : $programTesId;
        $bankSoal = $this->bankSoalRepo->semuaAktifDenganProgramTesBerurutan($programTesId);

        if ($bankSoalTerpilih !== null && ! $bankSoal->contains('id', $bankSoalTerpilih->id)) {
            $bankSoal = $bankSoal->push($bankSoalTerpilih)->sortBy('nama')->values();
        }

        $bankIds = $bankSoalId !== null
            ? ($bankSoalTerpilih !== null ? [$bankSoalTerpilih->id] : [])
            : $bankSoal->pluck('id')->all();
        $partSoal = $this->partSoalRepo->semuaDenganJumlahSoal($bankIds);
        $partSoalDalamUjianAktif = array_fill_keys(
            $this->layananUjian->idPartSoalDalamUjianAktif($partSoal->pluck('id')->all()),
            true,
        );
        $partSoal->each(fn (PartSoal $part): mixed => $part->setAttribute(
            'dipakai_ujian_aktif',
            isset($partSoalDalamUjianAktif[$part->id]),
        ));

        return [
            'partSoal' => $partSoal,
            'bankSoal' => $bankSoal->values(),
            'programTes' => $this->programTesRepo->semuaAktifBerurutan(),
            'bankSoalTerpilihId' => $bankSoalTerpilih !== null ? $bankSoalTerpilih->id : $bankSoalId,
            'programTesTerpilihId' => $programTesId,
            'opsiSection' => $bankSoalTerpilih !== null
                ? $this->sectionRepo->semuaAktifBerurutan($bankSoalTerpilih->program_tes_id)->map(fn (Section $section) => ['value' => $section->id, 'label' => $section->nama, 'kode' => $section->kode])->toArray()
                : [],
        ];
    }

    public function buatPartSoal(array $data): void
    {
        DB::transaction(function () use ($data): void {
            $data = $this->bersihkanTeksOpsional($data);
            $bankSoalKonteksId = $data['bank_soal_konteks_id'] ?? null;
            unset($data['bank_soal_konteks_id']);
            $this->pastikanBankSoalKonteks($bankSoalKonteksId, $data['bank_soal_id']);
            $this->pastikanSectionMilikBank($data['bank_soal_id'], $data['section_id']);
            $data['urutan'] = $this->partSoalRepo->urutanBerikutnya($data['bank_soal_id'], $data['section_id']);
            $data['aktif'] = $data['aktif'] ?? true;

            $partSoal = $this->partSoalRepo->create($data);

            if ($partSoal->aktif) {
                $this->layananUjian->lampirkanPartSoalKeUjianNonaktif(new Collection([$partSoal]));
            }

            if (auth()->check()) {
                activity()
                    ->performedOn($partSoal)
                    ->event('created')
                    ->withProperties([
                        'bank_soal_id' => $partSoal->bank_soal_id,
                        'section_id' => $partSoal->section_id,
                        'nama' => $partSoal->nama,
                        'urutan' => $partSoal->urutan,
                    ])
                    ->log('part_soal_created');
            }
        });
    }

    public function perbaruiPartSoal(PartSoal $partSoal, array $data): void
    {
        $data = $this->bersihkanTeksOpsional($data);
        $bankSoalKonteksId = $data['bank_soal_konteks_id'] ?? null;
        unset($data['bank_soal_konteks_id']);

        DB::transaction(function () use ($partSoal, $data, $bankSoalKonteksId): void {
            $partSoalSaatIni = $this->partSoalRepo->find($partSoal->id) ?? $partSoal;
            $this->pastikanBankSoalKonteks($bankSoalKonteksId, $partSoalSaatIni->bank_soal_id);
            $this->pastikanBankSoalAktif($partSoalSaatIni->bank_soal_id);

            $bankSoalId = $data['bank_soal_id'];
            $sectionId = $data['section_id'];
            $pindahGrup = $bankSoalId !== $partSoalSaatIni->bank_soal_id
                || $sectionId !== $partSoalSaatIni->section_id;
            $aktifSebelum = (bool) $partSoalSaatIni->aktif;

            $partSoalSaatIni->fill($data);
            $kolomBerubah = array_keys($partSoalSaatIni->getDirty());

            if ($kolomBerubah === []) {
                return;
            }

            $this->pastikanSectionMilikBank($bankSoalId, $sectionId);

            $partSoalDipakaiUjianAktif = $this->layananUjian
                ->idPartSoalDalamUjianAktif([$partSoalSaatIni->id]) !== [];

            if ($pindahGrup && $partSoalDipakaiUjianAktif) {
                throw ValidationException::withMessages([
                    'part_soal' => 'Part soal tidak dapat dipindahkan bank atau sectionnya karena sedang dipakai ujian aktif.',
                ]);
            }

            if ($pindahGrup && $partSoalSaatIni->soal()->exists()) {
                throw ValidationException::withMessages([
                    'part_soal' => 'Part soal yang sudah memiliki soal tidak dapat dipindahkan bank atau sectionnya.',
                ]);
            }

            // Pindah bank/section menempatkan part di akhir grup tujuan.
            if ($pindahGrup) {
                $data['urutan'] = $this->partSoalRepo->urutanBerikutnya($bankSoalId, $sectionId);
            }

            $partSoalDiperbarui = $this->partSoalRepo->update($partSoalSaatIni, $data);

            if ($pindahGrup || ! $partSoalDiperbarui->aktif) {
                $this->layananUjian->hapusPartSoalDariUjianNonaktif([$partSoalDiperbarui->id]);
            }

            if ($partSoalDiperbarui->aktif && ($pindahGrup || ! $aktifSebelum)) {
                $this->layananUjian->lampirkanPartSoalKeUjianNonaktif(new Collection([$partSoalDiperbarui]));
            }

            if (auth()->check()) {
                activity()
                    ->performedOn($partSoalDiperbarui)
                    ->event('updated')
                    ->withProperties([
                        'bank_soal_id' => $partSoalDiperbarui->bank_soal_id,
                        'section_id' => $partSoalDiperbarui->section_id,
                        'nama' => $partSoalDiperbarui->nama,
                        'changed_fields' => $kolomBerubah,
                    ])
                    ->log('part_soal_updated');
            }
        });
    }

    /**
     * Terima daftar id part dalam urutan baru; order dihitung ulang per (bank, section).
     *
     * @param  array<string>  $ids
     */
    public function susunUlangPartSoal(array $ids): void
    {
        $ids = array_values($ids);

        DB::transaction(function () use ($ids): void {
            $partSoal = $this->partSoalRepo->temukanBanyak($ids);

            if (count($ids) !== $partSoal->count()) {
                throw ValidationException::withMessages([
                    'part_soal' => 'Daftar part soal mengandung data yang tidak ditemukan.',
                ]);
            }

            $kelompok = $partSoal
                ->groupBy(fn (PartSoal $part): string => $part->bank_soal_id.'|'.$part->section_id);

            if ($kelompok->count() !== 1) {
                throw ValidationException::withMessages([
                    'part_soal' => 'Urutan hanya dapat diubah untuk satu grup bank soal dan section.',
                ]);
            }

            $partGrup = $kelompok->first();
            $partPertama = $partGrup->first();
            $this->pastikanBankSoalAktif($partPertama->bank_soal_id);

            if ($this->layananUjian->idPartSoalDalamUjianAktif($ids) !== []) {
                throw ValidationException::withMessages([
                    'part_soal' => 'Urutan part soal tidak dapat diubah karena dipakai ujian aktif.',
                ]);
            }

            $idsTersedia = $this->partSoalRepo->idBerurutanDenganBankDanSection(
                $partPertama->bank_soal_id,
                $partPertama->section_id,
            );

            if (collect($ids)->sort()->values()->all() !== collect($idsTersedia)->sort()->values()->all()) {
                throw ValidationException::withMessages([
                    'part_soal' => 'Daftar part soal harus lengkap untuk grup yang dipilih.',
                ]);
            }

            $partSoalById = $partSoal->keyBy('id');
            foreach ($ids as $index => $id) {
                $this->partSoalRepo->update($partSoalById[$id], ['urutan' => -($index + 1)]);
            }

            foreach ($ids as $index => $id) {
                $this->partSoalRepo->update($partSoalById[$id], ['urutan' => $index + 1]);
            }

            if (auth()->check()) {
                $bankSoal = $this->bankSoalRepo->find($partPertama->bank_soal_id);

                if ($bankSoal !== null) {
                    activity()
                        ->performedOn($bankSoal)
                        ->event('updated')
                        ->withProperties([
                            'bank_soal_id' => $partPertama->bank_soal_id,
                            'section_id' => $partPertama->section_id,
                            'part_soal_ids' => $ids,
                        ])
                        ->log('part_soal_reordered');
                }
            }
        });
    }

    public function hapusPartSoal(PartSoal $partSoal, ?string $bankSoalKonteksId = null): void
    {
        DB::transaction(function () use ($partSoal, $bankSoalKonteksId): void {
            $partSoalSaatIni = $this->partSoalRepo->find($partSoal->id) ?? $partSoal;
            $this->pastikanBankSoalKonteks($bankSoalKonteksId, $partSoalSaatIni->bank_soal_id);
            $this->pastikanBankSoalAktif($partSoalSaatIni->bank_soal_id);

            if ($this->layananUjian->idPartSoalDalamUjianAktif([$partSoalSaatIni->id]) !== []) {
                throw new PesanPenggunaException('Part soal tidak bisa dihapus karena sedang dipakai ujian aktif.');
            }

            if ($partSoalSaatIni->soal()->exists()) {
                throw new PesanPenggunaException('Part soal tidak bisa dihapus karena masih memiliki soal.');
            }

            $this->layananUjian->hapusPartSoalDariUjianNonaktif([$partSoalSaatIni->id]);

            if (auth()->check()) {
                activity()
                    ->performedOn($partSoalSaatIni)
                    ->event('deleted')
                    ->withProperties([
                        'bank_soal_id' => $partSoalSaatIni->bank_soal_id,
                        'section_id' => $partSoalSaatIni->section_id,
                        'nama' => $partSoalSaatIni->nama,
                    ])
                    ->log('part_soal_deleted');
            }

            $this->partSoalRepo->delete($partSoalSaatIni);
        });
    }

    public function dataDaftarFakultas(): array
    {
        return [
            'fakultas' => $this->fakultasRepo->semuaDenganJumlahProgramStudi(),
        ];
    }

    public function buatFakultas(array $data): void
    {
        $fakultas = $this->fakultasRepo->create($data);

        if (auth()->check()) {
            activity()
                ->performedOn($fakultas)
                ->withProperties([
                    'kode' => $fakultas->kode,
                    'nama' => $fakultas->nama,
                ])
                ->log('fakultas_created');
        }
    }

    public function perbaruiFakultas(Fakultas $fakultas, array $data): void
    {
        if (array_key_exists('aktif', $data)
            && ! $data['aktif']
            && $fakultas->programStudi()->where('aktif', true)->exists()) {
            throw ValidationException::withMessages([
                'aktif' => 'Fakultas tidak dapat dinonaktifkan karena masih memiliki program studi aktif. Nonaktifkan program studi terlebih dahulu.',
            ]);
        }

        $this->fakultasRepo->update($fakultas, $data);

        if (auth()->check()) {
            activity()
                ->performedOn($fakultas)
                ->withProperties([
                    'changed_fields' => array_keys($data),
                ])
                ->log('fakultas_updated');
        }
    }

    public function hapusFakultas(Fakultas $fakultas): void
    {
        if ($fakultas->programStudi()->exists()) {
            throw new PesanPenggunaException('Fakultas tidak dapat dihapus karena masih memiliki program studi.');
        }

        if ($this->penggunaRepo->memilikiProfilDenganFakultas($fakultas->id)) {
            throw new PesanPenggunaException('Fakultas tidak dapat dihapus karena masih digunakan profil peserta.');
        }

        $this->fakultasRepo->delete($fakultas);

        if (auth()->check()) {
            activity()
                ->performedOn($fakultas)
                ->withProperties([
                    'kode' => $fakultas->kode,
                    'nama' => $fakultas->nama,
                ])
                ->log('fakultas_deleted');
        }
    }

    public function dataDaftarProgramStudi(): array
    {
        return [
            'fakultas' => $this->fakultasRepo->semuaDenganJumlahProgramStudi(),
        ];
    }

    public function dataDaftarProgramStudiPerFakultas(Fakultas $fakultas): array
    {
        return [
            'fakultas' => $fakultas,
            'programStudi' => $this->programStudiRepo->semuaDenganFakultasId($fakultas->id),
        ];
    }

    public function dataTambahProgramStudiMassal(Fakultas $fakultas): array
    {
        return [
            'fakultas' => $fakultas,
        ];
    }

    public function buatProgramStudi(array $data): void
    {
        $programStudi = $this->programStudiRepo->create($data);

        if (auth()->check()) {
            activity()
                ->performedOn($programStudi)
                ->withProperties([
                    'kode' => $programStudi->kode,
                    'nama' => $programStudi->nama,
                    'fakultas_id' => $programStudi->fakultas_id,
                ])
                ->log('program_studi_created');
        }
    }

    /**
     * @param  array<int, array{nama: string, kode: string, aktif?: bool}>  $data
     */
    public function buatBanyakProgramStudi(Fakultas $fakultas, array $data): void
    {
        if (! $fakultas->aktif) {
            throw ValidationException::withMessages([
                'fakultas_id' => 'Fakultas tidak aktif. Aktifkan fakultas terlebih dahulu.',
            ]);
        }

        $programStudi = array_map(
            static fn (array $row): array => [
                'fakultas_id' => $fakultas->id,
                'nama' => $row['nama'],
                'kode' => $row['kode'],
                'aktif' => $row['aktif'] ?? true,
            ],
            $data,
        );

        DB::transaction(function () use ($fakultas, $programStudi): void {
            $this->programStudiRepo->createMany($programStudi);

            if (auth()->check()) {
                activity()
                    ->performedOn($fakultas)
                    ->withProperties([
                        'jumlah' => count($programStudi),
                        'program_studi' => array_map(
                            fn (array $row): string => $row['nama'].' ('.$row['kode'].')',
                            $programStudi,
                        ),
                    ])
                    ->log('program_studi_bulk_created');
            }
        });
    }

    public function perbaruiProgramStudi(ProgramStudi $programStudi, array $data): void
    {
        unset($data['fakultas_id']);

        $akanAktif = array_key_exists('aktif', $data)
            ? (bool) $data['aktif']
            : $programStudi->aktif;

        if ($akanAktif
            && ! $programStudi->fakultas()->where('aktif', true)->exists()) {
            throw ValidationException::withMessages([
                'aktif' => 'Program studi tidak dapat diaktifkan karena fakultas tidak aktif.',
            ]);
        }

        $this->programStudiRepo->update($programStudi, $data);

        if (auth()->check()) {
            activity()
                ->performedOn($programStudi)
                ->withProperties([
                    'changed_fields' => array_keys($data),
                ])
                ->log('program_studi_updated');
        }
    }

    public function hapusProgramStudi(ProgramStudi $programStudi): void
    {
        if ($this->ujianRepo->memilikiProgramStudi($programStudi->id)) {
            throw new PesanPenggunaException('Program studi tidak dapat dihapus karena digunakan pada lingkup ujian.');
        }

        if ($this->penggunaRepo->memilikiProfilDenganProgramStudi($programStudi->id)) {
            throw new PesanPenggunaException('Program studi tidak dapat dihapus karena masih digunakan profil peserta.');
        }

        if ($this->penggunaRepo->memilikiPenggunaDenganProgramStudi($programStudi->id)) {
            throw new PesanPenggunaException('Program studi tidak dapat dihapus karena masih digunakan pada pengguna.');
        }

        $this->programStudiRepo->delete($programStudi);

        if (auth()->check()) {
            activity()
                ->performedOn($programStudi)
                ->withProperties([
                    'kode' => $programStudi->kode,
                    'nama' => $programStudi->nama,
                    'fakultas_id' => $programStudi->fakultas_id,
                ])
                ->log('program_studi_deleted');
        }
    }

    public function dataDaftarInterpretasiSkor(): array
    {
        return [
            'programTes' => $this->programTesRepo->semuaDenganJumlahBankSoal(),
        ];
    }

    public function dataDaftarInterpretasiSkorPerProgramTes(ProgramTes $programTes): array
    {
        return [
            'programTes' => $programTes,
            'interpretasiSkor' => $this->interpretasiSkorRepo->semuaDenganProgramTes($programTes->id),
        ];
    }

    public function buatInterpretasiSkor(array $data): void
    {
        $this->pastikanProgramTesTidakDipakaiUjianAktif(
            $data['program_tes_id'],
            'Interpretasi skor tidak dapat ditambahkan karena program tes dipakai ujian aktif.',
        );

        $this->validasiRentangInterpretasi(
            $data['skema_penilaian_id'],
            [$data],
            atribut: 'skor_maksimum',
            wajibMenutupTotal: true,
        );

        $interpretasi = $this->interpretasiSkorRepo->create($this->bersihkanTeksOpsional($data));

        if (auth()->check()) {
            activity()
                ->performedOn($interpretasi)
                ->withProperties([
                    'skor_minimum' => $interpretasi->skor_minimum,
                    'skor_maksimum' => $interpretasi->skor_maksimum,
                    'tingkat_cefr' => $interpretasi->tingkat_cefr,
                ])
                ->log('interpretasi_skor_created');
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $data
     */
    public function buatBanyakInterpretasiSkor(
        ProgramTes $programTes,
        array $data,
        string $skemaPenilaianId,
    ): void {
        $this->pastikanProgramTesTidakDipakaiUjianAktif(
            $programTes->id,
            'Interpretasi skor tidak dapat ditambahkan karena program tes dipakai ujian aktif.',
        );

        $interpretasiSkor = array_map(
            fn (array $row): array => $this->bersihkanTeksOpsional([
                'skema_penilaian_id' => $skemaPenilaianId,
                'program_tes_id' => $programTes->id,
                'skor_minimum' => $row['skor_minimum'],
                'skor_maksimum' => $row['skor_maksimum'],
                'tingkat_cefr' => $row['tingkat_cefr'],
                'label_tingkat' => $row['label_tingkat'],
                'lulus' => $row['lulus'] ?? false,
                'deskripsi' => $row['deskripsi'] ?? null,
            ]),
            $data,
        );

        $this->validasiRentangInterpretasi(
            $skemaPenilaianId,
            $interpretasiSkor,
            wajibMenutupTotal: true,
        );

        DB::transaction(function () use ($interpretasiSkor): void {
            $this->interpretasiSkorRepo->createMany($interpretasiSkor);
        });

        if (auth()->check()) {
            activity()
                ->performedOn($programTes)
                ->withProperties([
                    'jumlah' => count($interpretasiSkor),
                    'rentang' => array_map(
                        fn (array $row): string => $row['skor_minimum'].'-'.$row['skor_maksimum'],
                        $interpretasiSkor,
                    ),
                ])
                ->log('interpretasi_skor_bulk_created');
        }
    }

    public function perbaruiInterpretasiSkor(InterpretasiSkor $interpretasi, array $data): void
    {
        $this->pastikanProgramTesTidakDipakaiUjianAktif(
            $interpretasi->program_tes_id,
            'Interpretasi skor tidak dapat diubah karena program tes dipakai ujian aktif.',
        );

        if ($interpretasi->skema_penilaian_id !== null) {
            $this->validasiRentangInterpretasi(
                $interpretasi->skema_penilaian_id,
                [$data],
                $interpretasi->id,
                'skor_maksimum',
                true,
            );
        }

        $this->interpretasiSkorRepo->update($interpretasi, $this->bersihkanTeksOpsional($data));

        if (auth()->check()) {
            activity()
                ->performedOn($interpretasi)
                ->withProperties([
                    'changed_fields' => array_keys($data),
                ])
                ->log('interpretasi_skor_updated');
        }
    }

    public function hapusInterpretasiSkor(InterpretasiSkor $interpretasi): void
    {
        $this->pastikanProgramTesTidakDipakaiUjianAktif(
            $interpretasi->program_tes_id,
            'Interpretasi skor tidak dapat dihapus karena program tes dipakai ujian aktif.',
        );

        if ($interpretasi->skema_penilaian_id !== null) {
            $this->validasiRentangInterpretasi($interpretasi->skema_penilaian_id, [], $interpretasi->id);
        }

        $this->interpretasiSkorRepo->delete($interpretasi);

        if (auth()->check()) {
            activity()
                ->performedOn($interpretasi)
                ->withProperties([
                    'skor_minimum' => $interpretasi->skor_minimum,
                    'skor_maksimum' => $interpretasi->skor_maksimum,
                    'tingkat_cefr' => $interpretasi->tingkat_cefr,
                ])
                ->log('interpretasi_skor_deleted');
        }
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>
     */
    public function dataDaftarSertifikat(array $filter = [], int $perPage = 10): array
    {
        $programTesId = $filter['f_program_tes_id'] ?? $filter['program_tes_id'] ?? null;
        $programTesTerpilih = is_string($programTesId) && $programTesId !== ''
            ? $this->programTesRepo->find($programTesId)
            : null;

        $jumlahPerProgramTes = $this->sertifikatRepo->jumlahPerProgramTes();
        $ringkasanProgramTes = $this->programTesRepo->semuaBerurutan()
            ->map(fn (ProgramTes $programTes): array => [
                'id' => $programTes->id,
                'kode' => $programTes->kode,
                'nama' => $programTes->nama,
                'jumlahSertifikat' => (int) ($jumlahPerProgramTes[$programTes->id] ?? 0),
            ])
            ->values()
            ->all();

        if ($programTesTerpilih === null) {
            return [
                'sertifikat' => [
                    'data' => [],
                    'links' => [],
                    'total' => 0,
                    'per_page' => $perPage,
                ],
                'ringkasanProgramTes' => $ringkasanProgramTes,
                'programTesTerpilih' => null,
                'programTesTerpilihId' => null,
            ];
        }

        $filter['f_program_tes_id'] = $programTesTerpilih->id;

        return [
            'sertifikat' => $this->sertifikatRepo->paginateDenganFilter($filter, $perPage),
            'ringkasanProgramTes' => $ringkasanProgramTes,
            'programTesTerpilih' => $programTesTerpilih,
            'programTesTerpilihId' => $programTesTerpilih->id,
        ];
    }

    public function hapusSertifikat(Sertifikat $sertifikat): void
    {
        $this->sertifikatRepo->delete($sertifikat);

        activity()
            ->performedOn($sertifikat)
            ->event('deleted')
            ->withProperties([
                'nomor_sertifikat' => $sertifikat->nomor_sertifikat,
                'sesi_ujian_id' => $sertifikat->sesi_ujian_id,
            ])
            ->log('Sertifikat dihapus');
    }

    public function fakultasAktif(): Collection
    {
        return $this->fakultasRepo->semuaAktifBerurutan();
    }

    public function programStudiAktif(): Collection
    {
        return $this->programStudiRepo->semuaAktifBerurutan();
    }

    public function programStudiUntukFormUjian(): Collection
    {
        return $this->programStudiRepo->semuaBerurutan();
    }

    public function partSoalAktif(): Collection
    {
        return $this->partSoalRepo->semuaAktifBerurutan();
    }

    public function sectionAktif(): Collection
    {
        return $this->sectionRepo->semuaAktifBerurutan();
    }

    public function programTesAktif(): Collection
    {
        return $this->programTesRepo->semuaAktifBerurutan();
    }

    private function sectionMemilikiAturanPenilaian(Section $section): bool
    {
        return $section->programTes()
            ->whereHas('aturanPenilaian', fn ($query) => $query->where('section_id', $section->id))
            ->exists();
    }

    private function pastikanProgramTesTidakDipakaiUjianAktif(string $programTesId, string $pesan): void
    {
        if ($this->layananUjian->adaUjianAktifUntukProgramTes($programTesId)) {
            throw new PesanPenggunaException($pesan);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rentangBaru
     */
    private function validasiRentangInterpretasi(
        string $skemaPenilaianId,
        array $rentangBaru = [],
        ?string $kecualiId = null,
        string $atribut = 'interpretasi_skor',
        bool $wajibMenutupTotal = false,
    ): void {
        $rentangLama = $this->interpretasiSkorRepo->semuaUntukSkema($skemaPenilaianId)
            ->when($kecualiId !== null, fn ($items) => $items->where('id', '!=', $kecualiId))
            ->map(fn (InterpretasiSkor $item): array => [
                'skor_minimum' => $item->skor_minimum,
                'skor_maksimum' => $item->skor_maksimum,
            ])
            ->values()
            ->all();

        $skema = $this->skemaRepo->temukanRingkas($skemaPenilaianId);

        if ($skema === null) {
            throw ValidationException::withMessages([
                $atribut => 'Skema penilaian tidak ditemukan.',
            ]);
        }

        $this->validasiInterpretasi->pastikanValid(
            [...$rentangLama, ...$rentangBaru],
            $skema->skala_total_minimum !== null ? (float) $skema->skala_total_minimum : null,
            $skema->skala_total_maksimum !== null ? (float) $skema->skala_total_maksimum : null,
            $wajibMenutupTotal,
            $atribut,
        );
    }

    private function bersihkanTeksOpsional(array $data): array
    {
        foreach (['deskripsi', 'petunjuk', 'petunjuk_pengerjaan'] as $kolom) {
            if (! empty($data[$kolom])) {
                $data[$kolom] = Purifier::clean($data[$kolom]);
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function simpanKebijakanJikaDikirim(Section $section, array $data): void
    {
        if (! array_key_exists('ketentuan_materi', $data)
            && ! array_key_exists('aturan_media', $data)) {
            return;
        }

        $ketentuanMateri = $data['ketentuan_materi'] ?? null;
        $aturanMedia = $data['aturan_media'] ?? null;
        $adaNilaiPolicy = $ketentuanMateri !== null
            || (is_array($aturanMedia) && count(array_filter($aturanMedia, fn ($value): bool => $value !== null)) > 0);

        if (! $adaNilaiPolicy) {
            $this->kebijakanMateri->hapusUntukSection($section->id);

            return;
        }

        $jenisMedia = ['text', 'audio', 'image'];
        if (! is_string($ketentuanMateri)
            || ! is_array($aturanMedia)
            || array_diff($jenisMedia, array_keys($aturanMedia)) !== []
            || count(array_filter($aturanMedia, fn ($value): bool => $value === null)) > 0) {
            throw ValidationException::withMessages([
                'ketentuan_materi' => 'Konfigurasi materi dan seluruh aturan media harus diisi lengkap.',
            ]);
        }

        $this->kebijakanMateri->simpanUntukSection(
            $section->id,
            $ketentuanMateri,
            $aturanMedia,
        );
    }

    private function pastikanBankSoalKonteks(
        ?string $bankSoalKonteksId,
        ?string $bankSoalId = null,
        ?string $programTesId = null,
    ): void {
        if ($bankSoalKonteksId === null) {
            return;
        }

        $bankSoalKonteks = $this->bankSoalRepo->find($bankSoalKonteksId);
        if ($bankSoalKonteks === null
            || ($bankSoalId !== null && $bankSoalKonteksId !== $bankSoalId)
            || ($programTesId !== null && $bankSoalKonteks->program_tes_id !== $programTesId)) {
            throw ValidationException::withMessages([
                'bank_soal_konteks_id' => 'Konteks bank soal tidak sesuai dengan data yang diubah.',
            ]);
        }

        if ($this->bankSoalRepo->digunakanDalamUjian($bankSoalKonteksId)) {
            throw ValidationException::withMessages([
                'bank_soal_konteks_id' => 'Data bank soal tidak dapat diubah karena sudah digunakan di ujian.',
            ]);
        }
    }

    private function pastikanBankSoalAktif(string $bankSoalId): void
    {
        $bankSoal = $this->bankSoalRepo->find($bankSoalId);

        if ($bankSoal === null || ! $bankSoal->aktif) {
            throw ValidationException::withMessages([
                'bank_soal_id' => 'Bank soal tidak aktif atau tidak ditemukan.',
            ]);
        }
    }

    private function pastikanSectionMilikBank(string $bankSoalId, string $sectionId): void
    {
        $bankSoal = $this->bankSoalRepo->find($bankSoalId);
        $section = $this->sectionRepo->find($sectionId);

        if ($bankSoal === null || ! $bankSoal->aktif) {
            throw ValidationException::withMessages([
                'bank_soal_id' => 'Bank soal tidak aktif atau tidak ditemukan.',
            ]);
        }

        if ($section === null || ! $section->aktif) {
            throw ValidationException::withMessages([
                'section_id' => 'Section tidak aktif atau tidak ditemukan.',
            ]);
        }

        if ($section->program_tes_id !== $bankSoal->program_tes_id) {
            throw ValidationException::withMessages([
                'section_id' => 'Section harus berasal dari program tes yang sama dengan bank soal.',
            ]);
        }
    }
}
