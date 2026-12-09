<?php

namespace App\Modules\Notifikasi\DTOs;

use App\Enums\TipeNotifikasi;

class DataNotifikasiBaru
{
    /**
     * @param  array<int, string>  $penggunaIds
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public readonly array $penggunaIds,
        public readonly TipeNotifikasi $tipe,
        public readonly string $judul,
        public readonly string $pesan,
        public readonly ?string $url = null,
        public readonly array $data = [],
        public readonly ?string $kunci = null,
    ) {}
}
