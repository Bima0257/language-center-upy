<?php

namespace App\Models;

use App\Enums\SubjekPesanKontak;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Pesan yang dikirim pengunjung melalui form Contact Us.
 *
 * @property string $id
 * @property string $nama
 * @property string $email
 * @property SubjekPesanKontak $subjek
 * @property string $pesan
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $dibaca_pada
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PesanKontak extends Model
{
    use HasUuids;

    protected $table = 'pesan_kontak';

    protected $fillable = [
        'nama',
        'email',
        'subjek',
        'pesan',
        'ip_address',
        'user_agent',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'subjek' => SubjekPesanKontak::class,
            'dibaca_pada' => 'datetime',
        ];
    }
}
