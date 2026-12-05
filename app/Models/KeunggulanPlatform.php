<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Keunggulan platform pada section Platform Advantages landing page.
 *
 * @property string $id
 * @property string $judul
 * @property string $deskripsi
 * @property string $ikon
 * @property int $urutan
 * @property bool $aktif
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class KeunggulanPlatform extends Model
{
    use HasUuids;

    protected $table = 'keunggulan_platform';

    protected $fillable = [
        'judul',
        'deskripsi',
        'ikon',
        'urutan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }
}
