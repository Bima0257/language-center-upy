<?php

namespace Tests\Feature\DataInduk;

use App\Models\BankSoal;
use App\Models\PartSoal;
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
}
