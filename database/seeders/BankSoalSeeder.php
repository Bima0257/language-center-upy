<?php

namespace Database\Seeders;

use App\Models\BankSoal;
use App\Models\PartSoal;
use App\Models\ProgramTes;
use App\Models\Section;
use Illuminate\Database\Seeder;

class BankSoalSeeder extends Seeder
{
    public function run(): void
    {
        $ept = ProgramTes::where('nama', 'EPT')->first();

        if ($ept === null) {
            throw new \RuntimeException('Program Tes EPT tidak ditemukan. Buat program tes terlebih dahulu.');
        }

        $listening = Section::where('program_tes_id', $ept->id)->where('nama', 'Listening')->first();
        $reading = Section::where('program_tes_id', $ept->id)->where('nama', 'Reading')->first();

        if ($listening === null || $reading === null) {
            throw new \RuntimeException('Section Listening dan Reading untuk EPT harus tersedia terlebih dahulu.');
        }

        $bankSoal = [
            [
                'nama' => 'Bank Soal Ujian Resmi',
                'deskripsi' => 'Kumpulan soal EPT untuk pelaksanaan ujian resmi',
            ],
            [
                'nama' => 'Bank Soal Ujian Tryout',
                'deskripsi' => 'Kumpulan soal EPT untuk pelaksanaan try out',
            ],
            [
                'nama' => 'Bank Soal Latihan',
                'deskripsi' => 'Bank soal latihan untuk pengelolaan admin',
            ],
        ];

        $definisiPart = [
            [
                $listening->id,
                'Listening Part 1',
                1,
                'Listen to each short conversation and choose the best answer.',
            ],
            [
                $listening->id,
                'Listening Part 2',
                2,
                'Listen to each longer conversation and answer the questions.',
            ],
            [
                $listening->id,
                'Listening Part 3',
                3,
                'Listen to each talk and answer the questions.',
            ],
            [
                $reading->id,
                'Reading Part 1',
                1,
                'Read each passage carefully and answer the questions.',
            ],
            [
                $reading->id,
                'Reading Part 2',
                2,
                'Choose the best answer to complete each sentence.',
            ],
        ];

        foreach ($bankSoal as $dataBank) {
            $bank = BankSoal::firstOrCreate(
                ['nama' => $dataBank['nama']],
                [
                    'program_tes_id' => $ept->id,
                    'deskripsi' => $dataBank['deskripsi'],
                    'aktif' => true,
                ],
            );

            foreach ($definisiPart as [$sectionId, $nama, $urutan, $petunjuk]) {
                PartSoal::firstOrCreate(
                    ['bank_soal_id' => $bank->id, 'section_id' => $sectionId, 'nama' => $nama],
                    ['urutan' => $urutan, 'petunjuk' => $petunjuk, 'aktif' => true],
                );
            }
        }
    }
}
