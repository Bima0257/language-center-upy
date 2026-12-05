<?php

namespace App\Enums;

/**
 * Kategori subjek pesan pada form Contact Us.
 */
enum SubjekPesanKontak: string
{
    case INFORMASI_PROGRAM_TES = 'informasi_program_tes';
    case PENDAFTARAN_TES = 'pendaftaran_tes';
    case JADWAL_PELAKSANAAN_TES = 'jadwal_pelaksanaan_tes';
    case HASIL_TES_SERTIFIKAT = 'hasil_tes_sertifikat';
    case KENDALA_TEKNIS = 'kendala_teknis';
    case PERTANYAAN_LAINNYA = 'pertanyaan_lainnya';

    public function label(): string
    {
        return match ($this) {
            self::INFORMASI_PROGRAM_TES => 'Informasi Program Tes',
            self::PENDAFTARAN_TES => 'Pendaftaran Tes',
            self::JADWAL_PELAKSANAAN_TES => 'Jadwal Pelaksanaan Tes',
            self::HASIL_TES_SERTIFIKAT => 'Hasil Tes dan Sertifikat',
            self::KENDALA_TEKNIS => 'Kendala Teknis',
            self::PERTANYAAN_LAINNYA => 'Pertanyaan Lainnya',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function opsi(): array
    {
        return array_map(
            fn (self $subjek): array => [
                'value' => $subjek->value,
                'label' => $subjek->label(),
            ],
            self::cases(),
        );
    }
}
