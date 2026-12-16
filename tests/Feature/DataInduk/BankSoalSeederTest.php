<?php

namespace Tests\Feature\DataInduk;

use App\Models\BankSoal;
use App\Models\PartSoal;
use App\Models\ProgramTes;
use App\Models\Soal;
use Database\Seeders\BankSoalLengkapSeeder;
use Database\Seeders\BankSoalSeeder;
use Database\Seeders\DataIndukSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankSoalSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_bank_soal_idempotent(): void
    {
        $this->seed(DataIndukSeeder::class);

        $jumlahBank = BankSoal::count();
        $jumlahPart = PartSoal::count();

        $this->seed(BankSoalSeeder::class);

        $this->assertSame($jumlahBank, BankSoal::count());
        $this->assertSame($jumlahPart, PartSoal::count());
    }

    public function test_seeder_lengkap_mengisi_soal_demo(): void
    {
        $this->seed(DataIndukSeeder::class);
        $this->seed(BankSoalLengkapSeeder::class);

        $this->assertSame(200, Soal::count());

        $bankResmi = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();

        $this->assertSame(5, PartSoal::where('bank_soal_id', $bankResmi->id)->count());
    }

    public function test_seeder_bank_soal_tetap_membuat_bank_untuk_ept_walau_nama_sama_ada_di_program_tes_lain(): void
    {
        $this->seed(DataIndukSeeder::class);

        $ept = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $programTesLain = ProgramTes::create([
            'kode' => '799',
            'nama' => 'Program Tes Lain Seeder Bank',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);

        BankSoal::where('program_tes_id', $ept->id)->delete();

        $bankProgramLain = collect(['Bank Soal Ujian Resmi', 'Bank Soal Ujian Tryout', 'Bank Soal Latihan'])
            ->map(fn (string $nama): BankSoal => BankSoal::create([
                'program_tes_id' => $programTesLain->id,
                'nama' => $nama,
                'aktif' => true,
            ]));

        $this->seed(BankSoalSeeder::class);

        $this->assertSame(3, BankSoal::where('program_tes_id', $ept->id)->count());
        $this->assertSame(3, BankSoal::where('program_tes_id', $programTesLain->id)->count());
        $this->assertSame(
            0,
            PartSoal::whereIn('bank_soal_id', $bankProgramLain->pluck('id'))->count(),
        );
    }
}
