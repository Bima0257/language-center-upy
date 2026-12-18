<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Kode OTP verifikasi email milik satu pengguna.
 *
 * @property string $id
 * @property string $pengguna_id
 * @property string $kode_hash
 * @property Carbon $kedaluwarsa_pada
 * @property int $percobaan
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Pengguna $pengguna
 */
#[Fillable([
    'pengguna_id',
    'kode_hash',
    'kedaluwarsa_pada',
    'percobaan',
])]
class KodeVerifikasiEmail extends Model
{
    use HasUuids;

    protected $table = 'kode_verifikasi_email';

    protected function casts(): array
    {
        return [
            'kedaluwarsa_pada' => 'datetime',
            'percobaan' => 'integer',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id', 'id');
    }
}
