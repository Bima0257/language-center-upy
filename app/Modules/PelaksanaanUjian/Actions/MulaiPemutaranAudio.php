<?php

namespace App\Modules\PelaksanaanUjian\Actions;

use App\Enums\StatusSesi;
use App\Models\SesiUjian;
use App\Modules\PelaksanaanUjian\DTOs\HasilPemutaranAudio;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\PemutaranAudioSesiRepositoryInterface;
use App\Modules\PelaksanaanUjian\Services\LayananPelaksanaanUjian;
use App\Modules\PelaksanaanUjian\Services\LayananWaktuUjian;
use Illuminate\Validation\ValidationException;

class MulaiPemutaranAudio
{
    public function __construct(
        private LayananWaktuUjian $layananWaktu,
        private LayananPelaksanaanUjian $layananPelaksanaan,
        private PemutaranAudioSesiRepositoryInterface $pemutaranRepo,
    ) {}

    public function execute(SesiUjian $sesi, string $materiSoalId): HasilPemutaranAudio
    {
        $waktu = $this->layananWaktu->proses($sesi);

        if (! $waktu->sesiAktif()) {
            throw ValidationException::withMessages([
                'materi_soal_id' => 'Sesi ujian sudah tidak aktif. Audio tidak dapat diputar.',
            ]);
        }

        $sesiTerkini = $sesi->fresh();

        if ($sesiTerkini === null || $sesiTerkini->status !== StatusSesi::IN_PROGRESS) {
            throw ValidationException::withMessages([
                'materi_soal_id' => 'Sesi ujian sudah tidak aktif. Audio tidak dapat diputar.',
            ]);
        }

        if (! $this->layananPelaksanaan->materiAudioDalamSectionAktif($sesiTerkini, $materiSoalId)) {
            throw ValidationException::withMessages([
                'materi_soal_id' => 'Materi audio bukan bagian dari section yang sedang dikerjakan.',
            ]);
        }

        return new HasilPemutaranAudio(
            $this->pemutaranRepo->catatPemutaran($sesiTerkini->id, $materiSoalId),
        );
    }
}
