<?php

namespace App\Modules\Pengguna\Services;

use App\Exceptions\PesanPenggunaException;
use App\Models\KodeVerifikasiEmail;
use App\Models\Pengguna;
use App\Modules\Pengguna\Repositories\Contracts\KodeVerifikasiEmailRepositoryInterface;
use App\Notifications\VerifikasiEmail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LayananVerifikasiEmail
{
    public function __construct(
        private KodeVerifikasiEmailRepositoryInterface $kodeVerifikasiRepo,
    ) {}

    public function kirimKodeBaru(Pengguna $pengguna): void
    {
        if ($pengguna->hasVerifiedEmail()) {
            return;
        }

        $kode = $this->buatKode();
        $berlakuDetik = $this->berlakuDetik();

        $this->kodeVerifikasiRepo->perbaruiAtauBuat(
            $pengguna,
            Hash::make($kode),
            now()->addSeconds($berlakuDetik),
        );

        try {
            $pengguna->notify(new VerifikasiEmail($kode, $berlakuDetik));
        } catch (\Throwable $exception) {
            $this->kodeVerifikasiRepo->hapusUntukPengguna($pengguna->id);

            throw $exception;
        }
    }

    public function kirimKodeUlang(Pengguna $pengguna): void
    {
        if ($pengguna->hasVerifiedEmail()) {
            return;
        }

        $kodeVerifikasi = $this->kodeVerifikasiRepo->temukanUntukPengguna($pengguna->id);

        if ($kodeVerifikasi !== null && $kodeVerifikasi->kedaluwarsa_pada->isFuture()) {
            throw new PesanPenggunaException(
                'Kode verifikasi masih berlaku. Tunggu countdown selesai sebelum mengirim ulang kode.',
            );
        }

        $this->kirimKodeBaru($pengguna);
    }

    public function verifikasiKode(Pengguna $pengguna, string $kode): void
    {
        if ($pengguna->hasVerifiedEmail()) {
            return;
        }

        $kodeVerifikasi = $this->kodeVerifikasiRepo->temukanUntukPengguna($pengguna->id);

        if ($kodeVerifikasi === null) {
            throw ValidationException::withMessages([
                'kode' => 'Kode verifikasi tidak ditemukan. Silakan kirim ulang kode.',
            ]);
        }

        if (now()->greaterThanOrEqualTo($kodeVerifikasi->kedaluwarsa_pada)) {
            throw ValidationException::withMessages([
                'kode' => 'Kode verifikasi sudah kedaluwarsa. Silakan kirim ulang kode.',
            ]);
        }

        $batasPercobaan = (int) config('auth.verification.otp_max_attempts', 5);

        if ($kodeVerifikasi->percobaan >= $batasPercobaan) {
            throw ValidationException::withMessages([
                'kode' => 'Batas percobaan kode verifikasi terlampaui. Silakan kirim ulang kode setelah countdown selesai.',
            ]);
        }

        if (! Hash::check($kode, $kodeVerifikasi->kode_hash)) {
            $percobaanBaru = (int) $kodeVerifikasi->percobaan + 1;
            $this->kodeVerifikasiRepo->perbaruiPercobaan($kodeVerifikasi, $percobaanBaru);

            $pesan = $percobaanBaru >= $batasPercobaan
                ? 'Batas percobaan kode verifikasi terlampaui. Silakan kirim ulang kode setelah countdown selesai.'
                : 'Kode verifikasi salah.';

            throw ValidationException::withMessages(['kode' => $pesan]);
        }

        $baruDiverifikasi = false;

        DB::transaction(function () use ($pengguna, &$baruDiverifikasi): void {
            if ($pengguna->markEmailAsVerified()) {
                $this->kodeVerifikasiRepo->hapusUntukPengguna($pengguna->id);
                $baruDiverifikasi = true;
            }
        });

        if ($baruDiverifikasi) {
            event(new Verified($pengguna));
        }
    }

    /**
     * @return array{sisaDetik: int, bisaKirimUlang: bool}
     */
    public function dataHalaman(Pengguna $pengguna): array
    {
        $kodeVerifikasi = $this->kodeVerifikasiRepo->temukanUntukPengguna($pengguna->id);
        $sisaDetik = $kodeVerifikasi !== null ? $this->hitungSisaDetik($kodeVerifikasi) : 0;

        return [
            'sisaDetik' => $sisaDetik,
            'bisaKirimUlang' => $sisaDetik === 0,
        ];
    }

    private function buatKode(): string
    {
        return (string) random_int(100000, 999999);
    }

    private function berlakuDetik(): int
    {
        return max(1, (int) config('auth.verification.otp_expire_seconds', 60));
    }

    private function hitungSisaDetik(KodeVerifikasiEmail $kodeVerifikasi): int
    {
        return max(0, $kodeVerifikasi->kedaluwarsa_pada->getTimestamp() - now()->getTimestamp());
    }
}
