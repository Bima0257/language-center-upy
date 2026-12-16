<?php

namespace App\Modules\PelaksanaanUjian\DTOs;

class HasilSimpanNilaiOfflineMassal
{
    /**
     * @param  array<int, string>  $sertifikatGagal
     */
    public function __construct(
        public readonly int $total,
        public readonly int $lulus,
        public readonly int $tidakLulus,
        public readonly array $sertifikatGagal,
    ) {}
}
