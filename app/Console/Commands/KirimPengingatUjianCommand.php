<?php

namespace App\Console\Commands;

use App\Modules\PendaftaranUjian\Actions\KirimPengingatUjian;
use Illuminate\Console\Command;

class KirimPengingatUjianCommand extends Command
{
    protected $signature = 'ujian:kirim-pengingat
                            {--tanggal= : Tanggal slot ujian (Y-m-d), default besok}';

    protected $description = 'Kirim notifikasi pengingat H-1 untuk pendaftaran ujian yang disetujui';

    public function handle(KirimPengingatUjian $kirimPengingat): int
    {
        $tanggal = (string) ($this->option('tanggal') ?: now()->addDay()->toDateString());
        $jumlah = $kirimPengingat->execute($tanggal);

        $this->info("Pengingat ujian diproses untuk {$jumlah} pendaftaran pada {$tanggal}.");

        return self::SUCCESS;
    }
}
