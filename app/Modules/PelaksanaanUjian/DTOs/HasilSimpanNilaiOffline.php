<?php

namespace App\Modules\PelaksanaanUjian\DTOs;

use App\Models\Sertifikat;
use App\Models\SesiUjian;

class HasilSimpanNilaiOffline
{
    public function __construct(
        public readonly SesiUjian $sesi,
        public readonly ?Sertifikat $sertifikat,
        public readonly ?string $sertifikatError,
    ) {}
}
