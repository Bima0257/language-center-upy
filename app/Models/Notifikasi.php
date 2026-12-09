<?php

namespace App\Models;

use App\Enums\TipeNotifikasi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Notifikasi in-app milik satu pengguna.
 *
 * @property string $id
 * @property string $pengguna_id
 * @property TipeNotifikasi $tipe
 * @property string $judul
 * @property string $pesan
 * @property string|null $url
 * @property array<string, mixed>|null $data
 * @property string|null $kunci
 * @property Carbon|null $dibaca_pada
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Pengguna $pengguna
 */
#[Fillable([
    'pengguna_id',
    'tipe',
    'judul',
    'pesan',
    'url',
    'data',
    'kunci',
    'dibaca_pada',
])]
class Notifikasi extends Model
{
    use HasUuids;

    protected $table = 'notifikasi';

    protected function casts(): array
    {
        return [
            'tipe' => TipeNotifikasi::class,
            'data' => 'array',
            'dibaca_pada' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id', 'id');
    }
}
