<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/**
 * Periode pembukaan pendaftaran untuk satu periode pelaksanaan ujian.
 *
 * @property string $id
 * @property string $periode_ujian_id
 * @property string $nama
 * @property Carbon $tanggal_dibuka
 * @property string $jam_dibuka
 * @property Carbon $tanggal_ditutup
 * @property string $jam_ditutup
 * @property bool $aktif
 * @property string|null $catatan
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read PeriodeUjian $periodeUjian
 * @property-read Collection<int, SlotUjian> $slotUjian
 */
#[Fillable([
    'periode_ujian_id',
    'nama',
    'tanggal_dibuka',
    'jam_dibuka',
    'tanggal_ditutup',
    'jam_ditutup',
    'aktif',
    'catatan',
])]
class PeriodePendaftaranUjian extends Model
{
    use HasUuids;

    protected $table = 'periode_pendaftaran_ujian';

    protected function casts(): array
    {
        return [
            'tanggal_dibuka' => 'date',
            'tanggal_ditutup' => 'date',
            'aktif' => 'boolean',
        ];
    }

    public function periodeUjian(): BelongsTo
    {
        return $this->belongsTo(PeriodeUjian::class, 'periode_ujian_id', 'id');
    }

    public function slotUjian(): HasManyThrough
    {
        return $this->hasManyThrough(
            SlotUjian::class,
            PeriodeUjian::class,
            'id',
            'periode_ujian_id',
            'periode_ujian_id',
            'id',
        );
    }

    public function sedangDibuka(): bool
    {
        return $this->aktif
            && now()->greaterThanOrEqualTo($this->waktuDibuka())
            && now()->lessThanOrEqualTo($this->waktuDitutup());
    }

    public function status(): string
    {
        if (! $this->aktif) {
            return 'inactive';
        }

        if (now()->lt($this->waktuDibuka())) {
            return 'upcoming';
        }

        if (now()->gt($this->waktuDitutup())) {
            return 'closed';
        }

        return 'open';
    }

    private function waktuDibuka(): Carbon
    {
        return Carbon::parse($this->tanggal_dibuka->toDateString().' '.$this->jam_dibuka);
    }

    private function waktuDitutup(): Carbon
    {
        return Carbon::parse($this->tanggal_ditutup->toDateString().' '.$this->jam_ditutup);
    }
}
