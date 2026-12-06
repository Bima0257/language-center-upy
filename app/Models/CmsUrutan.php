<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Counter urutan untuk konten CMS.
 *
 * @property string $kunci
 * @property int $nilai_terakhir
 */
#[Fillable(['kunci', 'nilai_terakhir'])]
class CmsUrutan extends Model
{
    public $timestamps = false;

    protected $table = 'cms_urutan';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'nilai_terakhir' => 'integer',
        ];
    }
}
