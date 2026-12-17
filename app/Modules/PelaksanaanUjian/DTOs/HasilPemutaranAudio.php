<?php

namespace App\Modules\PelaksanaanUjian\DTOs;

final class HasilPemutaranAudio
{
    public function __construct(
        public readonly bool $bolehDiputar,
    ) {}
}
