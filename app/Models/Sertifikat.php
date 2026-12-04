<?php

namespace App\Models;

use App\Enums\StatusSertifikat;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Sertifikat hasil sesi ujian.
 *
 * @property string $id
 * @property string $sesi_ujian_id
 * @property string $nomor_sertifikat
 * @property string $verifikasi_token
 * @property Carbon $diterbitkan_pada
 * @property Carbon $berlaku_hingga
 * @property StatusSertifikat $status
 * @property Carbon|null $dicabut_pada
 * @property string|null $dicabut_oleh_id
 * @property string|null $alasan_pencabutan
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SesiUjian $sesiUjian
 * @property-read Pengguna|null $dicabutOleh
 */
class Sertifikat extends Model
{
    use HasUuids;

    protected $table = 'sertifikat';

    protected $fillable = [
        'sesi_ujian_id',
        'nomor_sertifikat',
        'diterbitkan_pada',
        'berlaku_hingga',
        'status',
        'dicabut_pada',
        'dicabut_oleh_id',
        'alasan_pencabutan',
    ];

    protected function casts(): array
    {
        return [
            'diterbitkan_pada' => 'datetime',
            'berlaku_hingga' => 'date',
            'status' => StatusSertifikat::class,
            'dicabut_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Sertifikat $sertifikat): void {
            $sertifikat->verifikasi_token ??= Str::random(64);
        });
    }

    public function sesiUjian(): BelongsTo
    {
        return $this->belongsTo(SesiUjian::class, 'sesi_ujian_id', 'id');
    }

    public function dicabutOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dicabut_oleh_id', 'id');
    }
}
