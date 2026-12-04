<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Slide konten pada bagian hero landing page.
 *
 * @property string $id
 * @property string $judul
 * @property string|null $subjudul
 * @property string|null $gambar
 * @property string|null $teks_alternatif
 * @property string|null $label_cta
 * @property string|null $url_cta
 * @property int $urutan
 * @property bool $aktif
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class SlideHero extends Model
{
    use HasUuids;

    protected $table = 'slide_hero';

    protected $fillable = [
        'judul',
        'subjudul',
        'gambar',
        'teks_alternatif',
        'label_cta',
        'url_cta',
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
