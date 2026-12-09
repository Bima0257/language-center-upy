<?php

namespace App\Enums;

/**
 * Jenis notifikasi in-app yang dikirim ke pengguna.
 */
enum TipeNotifikasi: string
{
    case PENDAFTARAN_DIAJUKAN = 'pendaftaran_diajukan';
    case PENDAFTARAN_DISETUJUI = 'pendaftaran_disetujui';
    case PENDAFTARAN_DITOLAK = 'pendaftaran_ditolak';
    case PENDAFTARAN_DIBATALKAN = 'pendaftaran_dibatalkan';
    case PENDAFTARAN_HANGUS = 'pendaftaran_hangus';
    case SESI_DIHENTIKAN = 'sesi_dihentikan';
    case PELANGGARAN_MELEBIHI_BATAS = 'pelanggaran_melebihi_batas';
    case HASIL_UJIAN_TERSEDIA = 'hasil_ujian_tersedia';
    case TINJAUAN_UJIAN_DIPERBARUI = 'tinjauan_ujian_diperbarui';
    case SERTIFIKAT_TERBIT = 'sertifikat_terbit';
    case SERTIFIKAT_DICABUT = 'sertifikat_dicabut';
    case PESAN_KONTAK_BARU = 'pesan_kontak_baru';
    case PENGINGAT_UJIAN = 'pengingat_ujian';

    public function label(): string
    {
        return match ($this) {
            self::PENDAFTARAN_DIAJUKAN => 'Pendaftaran diajukan',
            self::PENDAFTARAN_DISETUJUI => 'Pendaftaran disetujui',
            self::PENDAFTARAN_DITOLAK => 'Pendaftaran ditolak',
            self::PENDAFTARAN_DIBATALKAN => 'Pendaftaran dibatalkan',
            self::PENDAFTARAN_HANGUS => 'Pendaftaran hangus',
            self::SESI_DIHENTIKAN => 'Sesi dihentikan',
            self::PELANGGARAN_MELEBIHI_BATAS => 'Pelanggaran melebihi batas',
            self::HASIL_UJIAN_TERSEDIA => 'Hasil ujian tersedia',
            self::TINJAUAN_UJIAN_DIPERBARUI => 'Tinjauan ujian diperbarui',
            self::SERTIFIKAT_TERBIT => 'Sertifikat terbit',
            self::SERTIFIKAT_DICABUT => 'Sertifikat dicabut',
            self::PESAN_KONTAK_BARU => 'Pesan kontak baru',
            self::PENGINGAT_UJIAN => 'Pengingat ujian',
        };
    }
}
