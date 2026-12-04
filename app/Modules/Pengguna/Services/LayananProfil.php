<?php

namespace App\Modules\Pengguna\Services;

use App\Models\Pengguna;
use App\Models\ProfilPeserta;
use App\Modules\DataInduk\Repositories\Contracts\FakultasRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\ProgramStudiRepositoryInterface;
use App\Modules\Pengguna\Repositories\Contracts\PenggunaRepositoryInterface;
use App\Services\ImageCompressionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class LayananProfil
{
    public function __construct(
        private PenggunaRepositoryInterface $penggunaRepo,
        private FakultasRepositoryInterface $fakultasRepo,
        private ProgramStudiRepositoryInterface $programStudiRepo,
        private ImageCompressionService $imageCompression,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function dataProfil(Pengguna $pengguna): array
    {
        $pengguna = $this->penggunaRepo->muatProfilLengkap($pengguna);
        $profil = $pengguna->profilPeserta;

        return [
            'peserta' => $profil !== null ? $this->dataPeserta($profil) : null,
            'fakultas' => $this->fakultasRepo->semuaAktifBerurutan(),
            'programStudi' => $this->programStudiRepo->semuaAktifBerurutan(),
            'prodiTerkunci' => $profil !== null && $pengguna->sudahMemakaiUjian(),
            'identitasTerkunci' => $profil?->identitas_terkunci_pada !== null,
            'statistik' => [
                'pendaftaran' => (int) $pengguna->jumlah_pendaftaran,
                'ujian_diikuti' => (int) $pengguna->jumlah_ujian_diikuti,
                'hasil_ujian' => (int) $pengguna->jumlah_hasil_ujian,
            ],
        ];
    }

    public function perbaruiFoto(Pengguna $pengguna, UploadedFile $foto): void
    {
        $pathBaru = $this->imageCompression->storeCompressed($foto, 'photos');
        $pathLama = $pengguna->foto;

        try {
            $this->penggunaRepo->update($pengguna, ['foto' => $pathBaru]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($pathBaru);

            throw $exception;
        }

        if (filled($pathLama) && $pathLama !== $pathBaru) {
            Storage::disk('public')->delete($pathLama);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function dataPeserta(ProfilPeserta $profil): array
    {
        return [
            'jenis_peserta' => $profil->jenis_peserta->value,
            'label_jenis_peserta' => $profil->jenis_peserta->label(),
            'label_identitas' => $profil->jenis_peserta->labelIdentitas(),
            'nomor_identitas' => $profil->nomor_identitas,
            'institusi' => $profil->institusi,
            'fakultas_id' => $profil->fakultas_id,
            'fakultas' => $profil->fakultas?->nama,
            'program_studi_id' => $profil->program_studi_id,
            'program_studi' => $profil->programStudi?->nama,
            'tahun_mulai' => $profil->tahun_mulai,
        ];
    }
}
