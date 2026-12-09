<?php

namespace App\Enums;

enum JenisPeserta: string
{
    case MAHASISWA = 'mahasiswa';
    case DOSEN = 'dosen';
    case UMUM = 'umum';

    public function label(): string
    {
        return match ($this) {
            self::MAHASISWA => 'Mahasiswa',
            self::DOSEN => 'Dosen',
            self::UMUM => 'Umum',
        };
    }

    public function labelIdentitas(): string
    {
        return match ($this) {
            self::MAHASISWA => 'NIM',
            self::DOSEN => 'NIDN/NIP',
            self::UMUM => 'Nomor Identitas',
        };
    }

    public function memerlukanAkademik(): bool
    {
        return in_array($this, [self::MAHASISWA, self::DOSEN], true);
    }

    public function memerlukanTahun(): bool
    {
        return $this === self::MAHASISWA;
    }

    public function memerlukanInstitusi(): bool
    {
        return $this === self::UMUM;
    }

    /**
     * @return array<int, string>
     */
    public function fieldIdentitas(): array
    {
        return match ($this) {
            self::MAHASISWA => ['nomor_identitas', 'fakultas_id', 'program_studi_id', 'tahun_mulai'],
            self::DOSEN => ['nomor_identitas', 'fakultas_id', 'program_studi_id'],
            self::UMUM => ['nomor_identitas', 'institusi'],
        };
    }
}
