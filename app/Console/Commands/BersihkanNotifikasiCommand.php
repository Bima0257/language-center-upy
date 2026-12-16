<?php

namespace App\Console\Commands;

use App\Modules\Notifikasi\Repositories\Contracts\NotifikasiRepositoryInterface;
use Illuminate\Console\Command;

class BersihkanNotifikasiCommand extends Command
{
    protected $signature = 'notifikasi:bersihkan
                            {--hari=90 : Hapus notifikasi sudah dibaca yang lebih tua dari N hari}';

    protected $description = 'Hapus notifikasi yang sudah dibaca dan melewati masa retensi';

    public function handle(NotifikasiRepositoryInterface $notifikasiRepo): int
    {
        $hari = max(1, (int) $this->option('hari'));
        $jumlah = $notifikasiRepo->hapusDibacaSebelum(now()->subDays($hari));

        $this->info("{$jumlah} notifikasi sudah dibaca dibersihkan.");

        return self::SUCCESS;
    }
}
