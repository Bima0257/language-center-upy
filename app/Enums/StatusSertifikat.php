<?php

namespace App\Enums;

/**
 * Status keberlakuan sertifikat.
 */
enum StatusSertifikat: string
{
    case AKTIF = 'aktif';
    case DICABUT = 'dicabut';

    public function label(): string
    {
        return match ($this) {
            self::AKTIF => 'Aktif',
            self::DICABUT => 'Dicabut',
        };
    }
}
