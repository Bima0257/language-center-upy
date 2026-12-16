<?php

namespace App\Modules\Ujian\Services;

use App\Enums\JenisSection;
use App\Exceptions\PesanPenggunaException;
use App\Models\PartUjian;
use App\Models\Ujian;
use App\Modules\DataInduk\Repositories\Contracts\PartSoalRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\SectionRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\PartUjianRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\SoalRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LayananPartUjian
{
    public function __construct(
        private PartUjianRepositoryInterface $partRepo,
        private SoalRepositoryInterface $soalRepo,
        private PartSoalRepositoryInterface $partSoalRepo,
        private SectionRepositoryInterface $sectionRepo,
    ) {}

    public function buat(Ujian $ujian, array $data): PartUjian
    {
        $this->pastikanUjianTidakAktif($ujian);
        $this->pastikanBelumPunyaJadwalAtauSesi($ujian);

        return $this->partRepo->create([...$data, 'ujian_id' => $ujian->id]);
    }

    public function buatDenganIsiOtomatis(Ujian $ujian, array $data): int
    {
        return DB::transaction(function () use ($ujian, $data) {
            $part = $this->buat($ujian, $data);

            return $this->lampirkanSoalOtomatis($ujian, $part);
        });
    }

    public function perbarui(Ujian $ujian, PartUjian $part, array $data): PartUjian
    {
        $this->pastikanMilikUjian($ujian, $part);
        $this->pastikanUjianTidakAktif($ujian);
        $this->pastikanBelumPunyaJadwalAtauSesi($ujian);

        if (array_key_exists('section_id', $data)) {
            $section = $this->sectionRepo->find($data['section_id']);

            if ($section === null || ! $section->aktif || $section->program_tes_id !== $ujian->program_tes_id) {
                throw ValidationException::withMessages([
                    'section_id' => 'Section harus aktif dan berasal dari program tes yang sama.',
                ]);
            }
        }

        return $this->partRepo->update($part, $data);
    }

    public function hapus(Ujian $ujian, PartUjian $part): void
    {
        $this->pastikanMilikUjian($ujian, $part);
        $this->pastikanUjianTidakAktif($ujian);
        $this->pastikanBelumPunyaJadwalAtauSesi($ujian);

        $this->partRepo->delete($part);
    }

    public function simpanSusunan(Ujian $ujian, PartUjian $part, array $urutanPartSoal, array $urutanSoal): void
    {
        $this->pastikanMilikUjian($ujian, $part);
        $this->pastikanBelumPunyaJadwalAtauSesi($ujian);

        if (! empty($urutanSoal)) {
            $this->pastikanBolehMengaturUrutanSoal($part);
        }

        DB::transaction(function () use ($part, $urutanPartSoal, $urutanSoal) {
            if (! empty($urutanPartSoal)) {
                $partSoalIds = $this->partSoalRepo->idDenganBankDanSection($part->bank_soal_id, $part->section_id);

                foreach ($urutanPartSoal as $partSoal) {
                    if (! in_array($partSoal['part_soal_id'], $partSoalIds, true)) {
                        throw ValidationException::withMessages(['urutan_part_soal' => 'Part soal tidak valid untuk part ujian ini.']);
                    }

                    $this->partRepo->perbaruiAtauBuatPivotPartSoal($part->id, $partSoal['part_soal_id'], $partSoal['urutan']);
                }

                $this->nomoriUlangPart($part);
            }

            if (! empty($urutanSoal)) {
                $this->pastikanNomorUnik($urutanSoal, 'urutan_soal');
                $this->pastikanSoalDalamPart($part, $urutanSoal, 'urutan_soal');
                $this->pastikanSusunanSoalLengkap($part, $urutanSoal);
                $this->pastikanSoalTetapDalamPartSoal($part, $urutanSoal);
                $this->pastikanSoalTetapDalamMateriSoal($part, $urutanSoal);

                foreach ($urutanSoal as $soal) {
                    $this->partRepo->perbaruiUrutanSoal($part->id, $soal['soal_id'], $soal['nomor']);
                }
            }
        });
    }

    public function susunUlangSoal(Ujian $ujian, PartUjian $part, array $urutan): void
    {
        $this->pastikanMilikUjian($ujian, $part);
        $this->pastikanBelumPunyaJadwalAtauSesi($ujian);
        $this->pastikanBolehMengaturUrutanSoal($part);

        $this->pastikanNomorUnik($urutan, 'urutan');
        $this->pastikanSoalDalamPart($part, $urutan, 'urutan');
        $this->pastikanSusunanSoalLengkap($part, $urutan);
        $this->pastikanSoalTetapDalamPartSoal($part, $urutan);
        $this->pastikanSoalTetapDalamMateriSoal($part, $urutan);

        DB::transaction(function () use ($part, $urutan) {
            foreach ($urutan as $soal) {
                $this->partRepo->perbaruiUrutanSoal($part->id, $soal['soal_id'], $soal['nomor']);
            }
        });
    }

    public function susunUlangPartSoal(Ujian $ujian, PartUjian $part, array $urutan): void
    {
        $this->pastikanMilikUjian($ujian, $part);
        $this->pastikanBelumPunyaJadwalAtauSesi($ujian);

        $partSoalIds = $this->partSoalRepo->idDenganBankDanSection($part->bank_soal_id, $part->section_id);

        foreach ($urutan as $partSoal) {
            if (! in_array($partSoal['part_soal_id'], $partSoalIds, true)) {
                throw ValidationException::withMessages(['urutan' => 'Part soal tidak valid untuk part ujian ini.']);
            }
        }

        DB::transaction(function () use ($part, $urutan) {
            foreach ($urutan as $partSoal) {
                $this->partRepo->perbaruiAtauBuatPivotPartSoal($part->id, $partSoal['part_soal_id'], $partSoal['urutan']);
            }

            $this->nomoriUlangPart($part);
        });
    }

    private function lampirkanSoalOtomatis(Ujian $ujian, PartUjian $part): int
    {
        $soalTersedia = $this->soalRepo->soalDenganSectionUntukProgramTes($part->section_id, $ujian->program_tes_id, $part->bank_soal_id);

        $nomor = 1;
        foreach ($soalTersedia as $soal) {
            $this->partRepo->buatAtauTemukanPivotSoal($part->id, $soal->id, $nomor++);
        }

        $this->sinkronkanJumlahSoal($part);

        return $soalTersedia->count();
    }

    private function sinkronkanJumlahSoal(PartUjian $part): void
    {
        $this->partRepo->perbaruiJumlahSoal(
            $part,
            $this->partRepo->jumlahSoalDalamPart($part->id),
        );
    }

    private function pastikanNomorUnik(array $items, string $kunciKesalahan): void
    {
        $nomor = array_column($items, 'nomor');
        if (count($nomor) !== count(array_unique($nomor))) {
            throw ValidationException::withMessages([$kunciKesalahan => 'Nomor soal harus unik di seluruh part ujian.']);
        }
    }

    private function pastikanSoalDalamPart(PartUjian $part, array $items, string $kunciKesalahan): void
    {
        $idSoalPart = $this->partRepo->idSoalDalamPart($part->id);

        foreach ($items as $soal) {
            if (! in_array($soal['soal_id'], $idSoalPart, true)) {
                throw ValidationException::withMessages([$kunciKesalahan => 'Soal tidak terpasang di part ujian ini.']);
            }
        }
    }

    private function pastikanSusunanSoalLengkap(PartUjian $part, array $items): void
    {
        $idSoalSaatIni = $this->partRepo->idSoalDalamPart($part->id);
        $idSoalDiminta = array_column($items, 'soal_id');

        sort($idSoalSaatIni);
        sort($idSoalDiminta);

        if ($idSoalSaatIni !== $idSoalDiminta) {
            throw ValidationException::withMessages([
                'urutan_soal' => 'Susunan soal harus memuat seluruh soal di part ujian ini.',
            ]);
        }
    }

    private function pastikanBolehMengaturUrutanSoal(PartUjian $part): void
    {
        $part->loadMissing('section');

        if ($part->section->system_key !== JenisSection::READING) {
            throw ValidationException::withMessages([
                'urutan_soal' => 'Urutan soal hanya dapat diubah pada section Reading.',
            ]);
        }
    }

    private function pastikanSoalTetapDalamPartSoal(PartUjian $part, array $items): void
    {
        $barisSoal = $this->partRepo->barisSoalDenganSoal($part->id);
        $partSoalPerSoal = $barisSoal->mapWithKeys(
            fn ($baris): array => [
                $baris->soal_id => (string) ($baris->soal->part_soal_id ?? 'none'),
            ],
        );
        $urutanPartSaatIni = $barisSoal
            ->map(fn ($baris): string => (string) ($baris->soal->part_soal_id ?? 'none'))
            ->values()
            ->all();
        $urutanPartDiminta = collect($items)
            ->map(fn (array $item): string => (string) $partSoalPerSoal->get($item['soal_id']))
            ->values()
            ->all();

        if ($urutanPartSaatIni !== $urutanPartDiminta) {
            throw ValidationException::withMessages([
                'urutan_soal' => 'Soal tidak boleh dipindahkan ke part soal lain.',
            ]);
        }
    }

    private function pastikanSoalTetapDalamMateriSoal(PartUjian $part, array $items): void
    {
        $barisSoal = $this->partRepo->barisSoalDenganSoal($part->id);
        $materiPerSoal = $barisSoal->mapWithKeys(
            fn ($baris): array => [
                $baris->soal_id => $baris->soal->materi_soal_id,
            ],
        );

        $materiDiminta = collect($items)
            ->map(fn (array $item): ?string => $this->normalisasiMateriSoalId($materiPerSoal->get($item['soal_id'])))
            ->values()
            ->all();

        $this->pastikanMateriSoalTidakTerpecah($materiDiminta);

        $part->loadMissing('section');

        if ($part->section->system_key !== JenisSection::READING) {
            return;
        }

        $materiSaatIni = $barisSoal
            ->map(fn ($baris): ?string => $this->normalisasiMateriSoalId($baris->soal->materi_soal_id))
            ->values()
            ->all();
        $materiSaatIniTerisi = array_values(array_filter(
            $materiSaatIni,
            fn (?string $materiId): bool => $materiId !== null,
        ));
        $materiDimintaTerisi = array_values(array_filter(
            $materiDiminta,
            fn (?string $materiId): bool => $materiId !== null,
        ));

        if ($materiSaatIniTerisi !== $materiDimintaTerisi) {
            throw ValidationException::withMessages([
                'urutan_soal' => 'Pada section Reading, soal hanya dapat diurutkan di dalam materi soal yang sama.',
            ]);
        }
    }

    /**
     * @param  array<int, string|null>  $materiPerPosisi
     */
    private function pastikanMateriSoalTidakTerpecah(array $materiPerPosisi): void
    {
        $materiAktif = null;
        $materiSelesai = [];

        foreach ($materiPerPosisi as $materiId) {
            if ($materiId === null) {
                $materiAktif = null;

                continue;
            }

            if ($materiId === $materiAktif) {
                continue;
            }

            if (isset($materiSelesai[$materiId])) {
                throw ValidationException::withMessages([
                    'urutan_soal' => 'Soal dalam satu materi soal harus tetap berurutan dalam satu blok.',
                ]);
            }

            $materiSelesai[$materiId] = true;
            $materiAktif = $materiId;
        }
    }

    private function normalisasiMateriSoalId(mixed $materiSoalId): ?string
    {
        if ($materiSoalId === null || $materiSoalId === '') {
            return null;
        }

        return (string) $materiSoalId;
    }

    private function nomoriUlangPart(PartUjian $part): void
    {
        $idPartSoal = $this->partRepo->idPartSoalDalamPartBerurutan($part->id);
        $idPartSoalBawaan = $this->partSoalRepo->idBerurutanDenganBankDanSection($part->bank_soal_id, $part->section_id);

        $urutanPartSoal = array_values(array_unique(array_merge($idPartSoal, $idPartSoalBawaan)));

        $baris = $this->partRepo->barisSoalDenganSoal($part->id);

        $peringkat = function ($barisSoal) use ($urutanPartSoal) {
            $partSoalId = $barisSoal->soal->part_soal_id;
            if (! $partSoalId) {
                return 999999;
            }

            $index = array_search($partSoalId, $urutanPartSoal);

            return $index === false ? 999998 : $index;
        };

        $baris = $baris->sort(function ($a, $b) use ($peringkat) {
            $peringkatA = $peringkat($a);
            $peringkatB = $peringkat($b);

            if ($peringkatA !== $peringkatB) {
                return $peringkatA <=> $peringkatB;
            }

            return $a->urutan <=> $b->urutan;
        });

        $nomor = 1;
        foreach ($baris as $barisSoal) {
            $this->partRepo->perbaruiUrutanPivotSoal($barisSoal->id, $nomor++);
        }
    }

    private function pastikanMilikUjian(Ujian $ujian, PartUjian $part): void
    {
        if ($part->ujian_id !== $ujian->id) {
            throw (new ModelNotFoundException)->setModel(PartUjian::class, [$part->id]);
        }
    }

    private function pastikanUjianTidakAktif(Ujian $ujian): void
    {
        if ($ujian->aktif) {
            throw new PesanPenggunaException('Ujian aktif tidak dapat diubah. Nonaktifkan ujian terlebih dahulu.');
        }
    }

    private function pastikanBelumPunyaJadwalAtauSesi(Ujian $ujian): void
    {
        if ($ujian->periodeUjian()->exists() || $ujian->sesiUjian()->exists()) {
            throw new PesanPenggunaException('Part ujian tidak dapat diubah karena ujian sudah memiliki jadwal atau sesi.');
        }
    }
}
