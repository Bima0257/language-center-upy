<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use App\Enums\JenisPeserta;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Profil identitas peserta ujian (mahasiswa atau dosen).
 *
 * @property string $id
 * @property string $pengguna_id
 * @property JenisPeserta $jenis_peserta
 * @property JenisKelamin|null $jenis_kelamin
 * @property string|null $nomor_identitas
 * @property string|null $lokasi_ktm
 * @property string|null $fakultas_id
 * @property string|null $program_studi_id
 * @property int|null $tahun_mulai
 * @property Carbon|null $identitas_terkunci_pada
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Pengguna $pengguna
 * @property-read Fakultas|null $fakultas
 * @property-read ProgramStudi|null $programStudi
 */
#[Fillable([
    'pengguna_id',
    'jenis_peserta',
    'jenis_kelamin',
    'nomor_identitas',
    'lokasi_ktm',
    'fakultas_id',
    'program_studi_id',
    'tahun_mulai',
    'identitas_terkunci_pada',
])]
class ProfilPeserta extends Model
{
    use HasUuids;

    protected $table = 'profil_peserta';

    protected function casts(): array
    {
        return [
            'jenis_peserta' => JenisPeserta::class,
            'jenis_kelamin' => JenisKelamin::class,
            'tahun_mulai' => 'integer',
            'identitas_terkunci_pada' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id', 'id');
    }

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class, 'fakultas_id', 'id');
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class, 'program_studi_id', 'id');
    }
}
