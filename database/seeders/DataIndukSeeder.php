<?php

namespace Database\Seeders;

use App\Enums\JenisSection;
use App\Models\AturanPenilaian;
use App\Models\Fakultas;
use App\Models\InterpretasiSkor;
use App\Models\ProgramStudi;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\SkemaPenilaian;
use App\Modules\DataInduk\Services\LayananDataInduk;
use Illuminate\Database\Seeder;

class DataIndukSeeder extends Seeder
{
    public function run(): void
    {
        $layananDataInduk = app(LayananDataInduk::class);
        $ept = ProgramTes::where('nama', 'EPT')->first();

        if ($ept === null) {
            $ept = $layananDataInduk->buatProgramTes([
                'nama' => 'EPT',
                'batas_pelanggaran' => 3,
                'deskripsi' => 'English Proficiency Test',
                'aktif' => true,
            ]);
        }

        $sectionMenyimak = Section::where('program_tes_id', $ept->id)
            ->where('system_key', JenisSection::LISTENING->value)
            ->first();
        if ($sectionMenyimak === null) {
            $sectionMenyimak = $layananDataInduk->buatSection([
                'program_tes_id' => $ept->id,
                'nama' => 'Listening',
                'system_key' => JenisSection::LISTENING->value,
                'urutan' => 1,
                'durasi_menit' => 45,
                'aktif' => true,
            ]);
        }

        $sectionMembaca = Section::where('program_tes_id', $ept->id)
            ->where('system_key', JenisSection::READING->value)
            ->first();
        if ($sectionMembaca === null) {
            $sectionMembaca = $layananDataInduk->buatSection([
                'program_tes_id' => $ept->id,
                'nama' => 'Reading',
                'system_key' => JenisSection::READING->value,
                'urutan' => 2,
                'durasi_menit' => 75,
                'aktif' => true,
            ]);
        }

        $this->call(BankSoalSeeder::class);

        $this->seedFakultasDanProgramStudi();

        $skemaPenilaian = SkemaPenilaian::firstOrCreate(
            ['program_tes_id' => $ept->id],
            ['metode_total' => 'jumlah'],
        );

        $tabelKonversi = [];
        for ($skorMentah = 0; $skorMentah <= 50; $skorMentah++) {
            $tabelKonversi[(string) $skorMentah] = 100 + ($skorMentah * 2);
        }

        foreach ([$sectionMembaca, $sectionMenyimak] as $section) {
            AturanPenilaian::updateOrCreate(
                [
                    'skema_penilaian_id' => $skemaPenilaian->id,
                    'section_id' => $section->id,
                ],
                [
                    'program_tes_id' => $ept->id,
                    'kode_section' => $section->kode,
                    'tabel_konversi' => $tabelKonversi,
                    'skor_mentah_maksimum' => 50,
                    'skor_skala_minimum' => 100,
                    'skor_skala_maksimum' => 200,
                ],
            );
        }

        $interpretasiSkor = [
            ['min' => 380, 'max' => 400, 'cefr' => 'B2', 'label' => 'Excellent', 'passing' => true, 'desc' => 'Very Good User'],
            ['min' => 360, 'max' => 379, 'cefr' => 'B2-', 'label' => 'Very Good', 'passing' => true, 'desc' => 'Independent User'],
            ['min' => 340, 'max' => 359, 'cefr' => 'B1+', 'label' => 'Good', 'passing' => true, 'desc' => 'Upper Intermediate'],
            ['min' => 320, 'max' => 339, 'cefr' => 'B1', 'label' => 'Competent', 'passing' => true, 'desc' => 'Intermediate'],
            ['min' => 300, 'max' => 319, 'cefr' => 'B1-', 'label' => 'Satisfactory', 'passing' => true, 'desc' => 'Lower Intermediate'],
            ['min' => 280, 'max' => 299, 'cefr' => 'A2+', 'label' => 'Developing', 'passing' => false, 'desc' => 'Elementary Plus'],
            ['min' => 260, 'max' => 279, 'cefr' => 'A2', 'label' => 'Basic', 'passing' => false, 'desc' => 'Elementary'],
            ['min' => 240, 'max' => 259, 'cefr' => 'A1+', 'label' => 'Limited', 'passing' => false, 'desc' => 'High Beginner'],
            ['min' => 200, 'max' => 239, 'cefr' => 'A1', 'label' => 'Beginning', 'passing' => false, 'desc' => 'Beginner'],
        ];

        foreach ($interpretasiSkor as $interpretasi) {
            InterpretasiSkor::updateOrCreate(
                [
                    'skema_penilaian_id' => $skemaPenilaian->id,
                    'skor_minimum' => $interpretasi['min'],
                ],
                [
                    'program_tes_id' => $ept->id,
                    'skor_maksimum' => $interpretasi['max'],
                    'tingkat_cefr' => $interpretasi['cefr'],
                    'label_tingkat' => $interpretasi['label'],
                    'lulus' => $interpretasi['passing'],
                    'deskripsi' => $interpretasi['desc'],
                ],
            );
        }

        $aturanTersimpan = AturanPenilaian::where('skema_penilaian_id', $skemaPenilaian->id)->get();

        $skemaPenilaian->update([
            'skala_total_minimum' => $aturanTersimpan->sum('skor_skala_minimum'),
            'skala_total_maksimum' => $aturanTersimpan->sum('skor_skala_maksimum'),
        ]);
    }

    private function seedFakultasDanProgramStudi(): void
    {
        /** @var array<string, array{nama: string, program_studi: array<string, string>}> $dataFakultas */
        $dataFakultas = [
            'FKIP' => [
                'nama' => 'Fakultas Keguruan dan Ilmu Pendidikan',
                'program_studi' => [
                    'BK' => 'Bimbingan dan Konseling',
                    'PBSI' => 'Pendidikan Bahasa dan Sastra Indonesia',
                    'PBI' => 'Pendidikan Bahasa Inggris',
                    'PGPAUD' => 'Pendidikan Guru Pendidikan Anak Usia Dini',
                    'PGSD' => 'Pendidikan Guru Sekolah Dasar',
                    'PMAT' => 'Pendidikan Matematika',
                    'PLB' => 'Pendidikan Luar Biasa',
                    'PPKN' => 'Pendidikan Pancasila dan Kewarganegaraan',
                    'PVTO' => 'Pendidikan Vokasional Teknologi Otomotif',
                    'PSEJ' => 'Pendidikan Sejarah',
                    'MPD' => 'Magister Pendidikan Dasar (S2)',
                    'MPIPS' => 'Magister PIPS (S2)',
                    'PPG' => 'Pendidikan Profesi Guru',
                ],
            ],
            'FST' => [
                'nama' => 'Fakultas Sains dan Teknologi',
                'program_studi' => [
                    'ARS' => 'Arsitektur',
                    'FAR' => 'Farmasi',
                    'GIZ' => 'Gizi',
                    'IKOR' => 'Ilmu Keolahragaan',
                    'TI' => 'Informatika',
                    'TBMD' => 'Teknik Biomedis',
                    'TIND' => 'Teknik Industri',
                    'VOKELMED' => 'Vokasi Sarjana Terapan Teknologi Rekayasa Elektro-Medis',
                    'SI' => 'Sistem Informasi',
                ],
            ],
            'FBH' => [
                'nama' => 'Fakultas Bisnis dan Hukum',
                'program_studi' => [
                    'AKT' => 'Akuntansi',
                    'MAN' => 'Manajemen',
                    'BISDIG' => 'Bisnis Digital',
                    'HKMB' => 'Hukum Bisnis',
                    'MM' => 'Magister Manajemen (S2)',
                ],
            ],
            'FP' => [
                'nama' => 'Fakultas Pertanian',
                'program_studi' => [
                    'AGRO' => 'Agroteknologi',
                    'THP' => 'Teknologi Hasil Pertanian',
                ],
            ],
        ];

        $fakultasTeknikLama = Fakultas::where('kode', 'FT')->first();

        if ($fakultasTeknikLama !== null && ! Fakultas::where('kode', 'FST')->exists()) {
            $fakultasTeknikLama->update([
                'kode' => 'FST',
                'nama' => 'Fakultas Sains dan Teknologi',
                'aktif' => true,
            ]);
        }

        foreach ($dataFakultas as $kodeFakultas => $data) {
            $fakultas = Fakultas::updateOrCreate(
                ['kode' => $kodeFakultas],
                ['nama' => $data['nama'], 'aktif' => true],
            );

            foreach ($data['program_studi'] as $kodeProdi => $namaProdi) {
                ProgramStudi::updateOrCreate(
                    ['kode' => $kodeProdi],
                    [
                        'fakultas_id' => $fakultas->id,
                        'nama' => $namaProdi,
                        'aktif' => true,
                    ],
                );
            }
        }

        $fakultasTeknikLama = Fakultas::where('kode', 'FT')->first();

        if ($fakultasTeknikLama !== null && ! $fakultasTeknikLama->programStudi()->exists()) {
            $fakultasTeknikLama->update(['aktif' => false]);
        }
    }
}
