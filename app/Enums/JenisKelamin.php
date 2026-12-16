<?php

namespace App\Enums;

enum JenisKelamin: string
{
    case LAKI_LAKI = 'laki-laki';
    case PEREMPUAN = 'perempuan';

    public function label(): string
    {
        return match ($this) {
            self::LAKI_LAKI => 'Laki-laki',
            self::PEREMPUAN => 'Perempuan',
        };
    }
}
