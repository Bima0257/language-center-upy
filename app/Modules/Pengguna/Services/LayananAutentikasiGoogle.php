<?php

namespace App\Modules\Pengguna\Services;

use App\Exceptions\PesanPenggunaException;
use App\Models\Pengguna;
use App\Modules\Pengguna\Repositories\Contracts\PenggunaRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LayananAutentikasiGoogle
{
    public function __construct(
        private PenggunaRepositoryInterface $penggunaRepo,
    ) {}

    public function temukanDenganEmail(string $email): ?Pengguna
    {
        return $this->penggunaRepo->temukanDenganEmail(Str::lower(trim($email)));
    }

    public function temukanDenganGoogleId(string $googleId): ?Pengguna
    {
        return $this->penggunaRepo->temukanDenganGoogleId($googleId);
    }

    public function sinkronkanIdentitasGoogle(
        Pengguna $pengguna,
        string $googleId,
        ?string $avatarGoogle,
        string $emailGoogle,
    ): void {
        if (filled($pengguna->google_id) && $pengguna->google_id !== $googleId) {
            throw new PesanPenggunaException('Akun sudah terhubung ke akun Google lain.');
        }

        $payload = [
            'google_id' => $googleId,
            'avatar_google' => $avatarGoogle,
        ];

        if (
            Str::lower(trim($pengguna->email)) === Str::lower(trim($emailGoogle))
            && $pengguna->email_verified_at === null
        ) {
            $payload['email_verified_at'] = now();
        }

        $this->penggunaRepo->update($pengguna, $payload);
    }

    public function buatPenggunaGoogle(string $name, string $email, string $googleId, ?string $avatarGoogle): Pengguna
    {
        return DB::transaction(function () use ($name, $email, $googleId, $avatarGoogle) {
            $pengguna = $this->penggunaRepo->create([
                'name' => $name,
                'email' => Str::lower(trim($email)),
                'google_id' => $googleId,
                'avatar_google' => $avatarGoogle,
                'password' => bcrypt(Str::random(32)),
                'email_verified_at' => now(),
            ]);

            $pengguna->assignRole('peserta');

            return $pengguna;
        });
    }
}
