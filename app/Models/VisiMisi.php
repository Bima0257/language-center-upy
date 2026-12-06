<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Konten singleton section Visi & Misi pada landing page.
 *
 * @property string $id
 * @property string $singleton_key
 * @property string $visi
 * @property array<int, mixed>|null $misi
 * @property bool $aktif
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class VisiMisi extends Model
{
    use HasUuids;

    protected $table = 'visi_misi';

    protected $fillable = [
        'visi',
        'misi',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'misi' => 'array',
            'aktif' => 'boolean',
        ];
    }
}
