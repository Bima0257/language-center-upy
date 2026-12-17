<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Catatan pemutaran audio materi soal dalam satu sesi ujian.
 *
 * @property string $id
 * @property string $sesi_ujian_id
 * @property string $materi_soal_id
 * @property Carbon $diputar_pada
 * @property-read SesiUjian $sesiUjian
 * @property-read MateriSoal $materiSoal
 */
#[Fillable(['sesi_ujian_id', 'materi_soal_id', 'diputar_pada'])]
class PemutaranAudioSesi extends Model
{
    use HasUuids;

    protected $table = 'pemutaran_audio_sesi';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'diputar_pada' => 'datetime',
        ];
    }

    public function sesiUjian(): BelongsTo
    {
        return $this->belongsTo(SesiUjian::class, 'sesi_ujian_id', 'id');
    }

    public function materiSoal(): BelongsTo
    {
        return $this->belongsTo(MateriSoal::class, 'materi_soal_id', 'id');
    }
}
