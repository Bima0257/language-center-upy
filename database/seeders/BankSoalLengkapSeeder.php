<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class BankSoalLengkapSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(BankSoalSeeder::class);
        $this->call(SoalEptSeeder::class);
    }
}
