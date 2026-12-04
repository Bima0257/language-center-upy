<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Langkah pada section alur mengikuti tes di landing page.
 *
 * @property string $id
 * @property string $judul
 * @property string $deskripsi
 * @property int $urutan
 * @property bool $aktif
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class LangkahAlurTes extends Model
{
    use HasUuids;

    protected $table = 'langkah_alur_tes';

    protected $fillable = [
        'judul',
        'deskripsi',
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
