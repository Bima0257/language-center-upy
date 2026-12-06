<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Konten singleton kontak dan sosial media pada landing page.
 *
 * @property string $id
 * @property string $singleton_key
 * @property string|null $alamat
 * @property string|null $telepon
 * @property string|null $email
 * @property string|null $jam_operasional
 * @property string|null $maps_url
 * @property string|null $maps_embed_url
 * @property array<int, mixed>|null $sosial_media
 * @property bool $aktif
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Kontak extends Model
{
    use HasUuids;

    protected $table = 'kontak';

    protected $fillable = [
        'alamat',
        'telepon',
        'email',
        'jam_operasional',
        'maps_url',
        'maps_embed_url',
        'sosial_media',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'sosial_media' => 'array',
            'aktif' => 'boolean',
        ];
    }
}
