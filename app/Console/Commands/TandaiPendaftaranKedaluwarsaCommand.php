<?php

namespace App\Console\Commands;

use App\Modules\PendaftaranUjian\Actions\TandaiPendaftaranKedaluwarsa;
use Illuminate\Console\Command;

class TandaiPendaftaranKedaluwarsaCommand extends Command
{
    protected $signature = 'pendaftaran:tandai-kedaluwarsa';

    protected $description = 'Tandai pendaftaran ujian yang hangus (no-show) dan batalkan pending yang slotnya telah lewat';

    public function handle(TandaiPendaftaranKedaluwarsa $tandaiPendaftaran): int
    {
        $hasil = $tandaiPendaftaran->execute();

        $this->info(sprintf(
            'Pendaftaran hangus: %d, pending dibatalkan: %d.',
            $hasil['no_show'],
            $hasil['pending_dibatalkan'],
        ));

        return self::SUCCESS;
    }
}
