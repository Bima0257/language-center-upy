<?php

namespace App\Console\Commands;

use App\Modules\PelaksanaanUjian\Actions\SelesaikanSesiKedaluwarsa;
use Illuminate\Console\Command;

class SelesaikanSesiUjianKedaluwarsaCommand extends Command
{
    protected $signature = 'ujian:selesaikan-kedaluwarsa';

    protected $description = 'Selesaikan otomatis sesi ujian yang melewati durasi ujian';

    public function handle(SelesaikanSesiKedaluwarsa $selesaikanSesi): int
    {
        $hasil = $selesaikanSesi->execute();

        $this->info(sprintf(
            'Sesi diselesaikan: %d, gagal: %d.',
            $hasil['ditutup'],
            $hasil['gagal'],
        ));

        return self::SUCCESS;
    }
}
