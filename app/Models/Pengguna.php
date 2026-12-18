<?php

namespace App\Models;

use App\Enums\JenisPeserta;
use App\Enums\StatusPendaftaranUjian;
use App\Modules\Pengguna\Services\LayananVerifikasiEmail;
use App\Notifications\AturUlangSandi;
use Database\Factories\PenggunaFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

/**
 * Pengguna aplikasi dan identitas autentikasi Laravel.
 *
 * @property string $id
 * @property string $name
 * @property string|null $username
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property Carbon|null $password_set_at
 * @property string|null $nomor_telepon
 * @property string|null $foto
 * @property bool $aktif
 * @property bool $status
 * @property Carbon|null $last_login
 * @property int $session_version
 * @property string|null $google_id
 * @property string|null $avatar_google
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProfilPeserta|null $profilPeserta
 * @property-read Collection<int, ProgramStudi> $programStudis
 * @property-read Collection<int, SesiUjian> $sesiUjian
 * @property-read Collection<int, PendaftaranUjian> $pendaftaranUjian
 * @property-read int $jumlah_pendaftaran
 * @property-read int $jumlah_ujian_diikuti
 * @property-read int $jumlah_hasil_ujian
 */
#[Fillable(['name', 'username', 'email', 'password', 'password_set_at', 'nomor_telepon', 'foto', 'aktif', 'status', 'last_login', 'google_id', 'avatar_google', 'email_verified_at'])]
#[Hidden(['password', 'password_set_at', 'remember_token', 'session_version'])]
class Pengguna extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<PenggunaFactory> */
    use HasFactory, HasUuids, Notifiable;

    use HasRoles {
        roles as private spatieRoles;
    }

    protected $table = 'users';

    public function sendEmailVerificationNotification(): void
    {
        app(LayananVerifikasiEmail::class)->kirimKodeBaru($this);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new AturUlangSandi($token));
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login' => 'datetime',
            'password' => 'hashed',
            'password_set_at' => 'datetime',
            'aktif' => 'boolean',
            'status' => 'boolean',
            'session_version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Pengguna $pengguna): void {
            if (filled($pengguna->username)) {
                return;
            }

            $base = Str::slug(Str::before((string) $pengguna->email, '@')) ?: 'user';
            $username = $base;
            $suffix = 1;

            while (Pengguna::query()->where('username', $username)->exists()) {
                $username = $base.'-'.$suffix;
                $suffix++;
            }

            $pengguna->username = $username;
        });

        static::saving(function (Pengguna $pengguna): void {
            if ($pengguna->isDirty('email')) {
                $pengguna->email = Str::lower(trim($pengguna->email));
            }

            if ($pengguna->isDirty('password')) {
                $baruDibuatDenganGoogle = ! $pengguna->exists
                    && filled($pengguna->google_id)
                    && $pengguna->isDirty('google_id');

                if (! $baruDibuatDenganGoogle) {
                    $pengguna->password_set_at = now();
                }
            }

            if ($pengguna->isDirty('status')) {
                $pengguna->aktif = $pengguna->status;

                return;
            }

            if ($pengguna->isDirty('aktif')) {
                $pengguna->status = $pengguna->aktif;
            }
        });
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->spatieRoles();
    }

    public function profilPeserta(): HasOne
    {
        return $this->hasOne(ProfilPeserta::class, 'pengguna_id', 'id');
    }

    public function programStudis(): BelongsToMany
    {
        return $this->belongsToMany(
            ProgramStudi::class,
            'user_program_studi',
            'user_id',
            'program_studi_id',
        )->using(UserProgramStudi::class)->withTimestamps();
    }

    public function sesiUjian(): HasMany
    {
        return $this->hasMany(SesiUjian::class, 'pengguna_id', 'id');
    }

    public function pendaftaranUjian(): HasMany
    {
        return $this->hasMany(PendaftaranUjian::class, 'pengguna_id', 'id');
    }

    public function profilTerverifikasi(): bool
    {
        if (! $this->adalahPesertaUjian()) {
            return true;
        }

        $profil = $this->profilPeserta;

        if ($profil === null || ! filled($this->foto)) {
            return false;
        }

        return match ($profil->jenis_peserta) {
            JenisPeserta::MAHASISWA => filled($profil->nomor_identitas)
                && filled($profil->fakultas_id)
                && filled($profil->program_studi_id)
                && filled($profil->tahun_mulai)
                && filled($profil->lokasi_ktm),
            JenisPeserta::DOSEN => filled($profil->nomor_identitas)
                && filled($profil->fakultas_id)
                && filled($profil->program_studi_id),
        };
    }

    public function adalahPesertaUjian(): bool
    {
        return $this->hasRole('peserta');
    }

    public function perluMembuatPassword(): bool
    {
        return filled($this->google_id) && $this->password_set_at === null;
    }

    public function sudahMemakaiUjian(): bool
    {
        return $this->sesiUjian()
            ->whereNotNull('slot_ujian_id')
            ->exists()
            || $this->pendaftaranUjian()
                ->whereIn('status', [
                    StatusPendaftaranUjian::APPROVED,
                    StatusPendaftaranUjian::EXPIRED,
                ])
                ->exists();
    }

    public function rotasiVersiSesi(): int
    {
        $this->increment('session_version');
        $this->refresh();

        return (int) $this->session_version;
    }

    public function rotasiTokenIngat(): void
    {
        $this->setRememberToken(Str::random(60));
        $this->save();
    }
}
