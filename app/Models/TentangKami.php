<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Konten singleton section Tentang pada landing page.
 *
 * @property string $id
 * @property string $singleton_key
 * @property string $judul
 * @property string $nama
 * @property string $deskripsi
 * @property array<int, mixed>|null $poin
 * @property string|null $gambar
 * @property string|null $teks_alternatif
 * @property bool $aktif
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TentangKami extends Model
{
    use HasUuids;

    protected $table = 'tentang_kami';

    protected $fillable = [
        'judul',
        'nama',
        'deskripsi',
        'poin',
        'gambar',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'poin' => 'array',
            'aktif' => 'boolean',
        ];
    }
}
