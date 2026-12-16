<?php

namespace App\Modules\Pengguna\Services;

use App\Exceptions\PesanPenggunaException;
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
        $fakultas = $profil !== null
            ? $this->fakultasRepo->semuaBerurutan()
                ->filter(fn ($item): bool => $item->aktif || $item->id === $profil->fakultas_id)
                ->values()
            : collect();
        $programStudi = $profil !== null
            ? $this->programStudiRepo->semuaBerurutan()
                ->filter(fn ($item): bool => $item->aktif || $item->id === $profil->program_studi_id)
                ->values()
            : collect();

        return [
            'peserta' => $profil !== null ? $this->dataPeserta($profil) : null,
            'fakultas' => $fakultas,
            'programStudi' => $programStudi,
            'prodiTerkunci' => $profil !== null && $pengguna->sudahMemakaiUjian(),
            'identitasTerkunci' => $profil?->identitas_terkunci_pada !== null,
            'statistik' => [
                'pendaftaran' => (int) $pengguna->jumlah_pendaftaran,
                'ujian_diikuti' => (int) $pengguna->jumlah_ujian_diikuti,
                'hasil_ujian' => (int) $pengguna->jumlah_hasil_ujian,
            ],
        ];
    }

    public function perbaruiFoto(Pengguna $pengguna, UploadedFile $foto, bool $hapusFileLama = true): string
    {
        $pathBaru = $this->imageCompression->storeCompressed($foto, 'photos');
        $pathLama = $pengguna->foto;

        try {
            $this->penggunaRepo->update($pengguna, ['foto' => $pathBaru]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($pathBaru);

            throw $exception;
        }

        if ($hapusFileLama && filled($pathLama) && $pathLama !== $pathBaru) {
            Storage::disk('public')->delete($pathLama);
        }

        return $pathBaru;
    }

    public function perbaruiKtm(Pengguna $pengguna, UploadedFile $ktm, bool $hapusFileLama = true): string
    {
        $pathBaru = $this->imageCompression->storeCompressed($ktm, 'ktm', 'local');
        $profil = $pengguna->load('profilPeserta')->profilPeserta;

        if ($profil === null) {
            Storage::disk('local')->delete($pathBaru);

            throw new PesanPenggunaException('Profil peserta belum tersedia.');
        }

        $pathLama = $profil->lokasi_ktm;

        try {
            $this->penggunaRepo->perbaruiProfilPeserta($pengguna, ['lokasi_ktm' => $pathBaru]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($pathBaru);

            throw $exception;
        }

        if ($hapusFileLama && filled($pathLama) && $pathLama !== $pathBaru) {
            Storage::disk('local')->delete($pathLama);
        }

        return $pathBaru;
    }

    /**
     * @return array<string, mixed>
     */
    private function dataPeserta(ProfilPeserta $profil): array
    {
        return [
            'jenis_peserta' => $profil->jenis_peserta->value,
            'label_jenis_peserta' => $profil->jenis_peserta->label(),
            'jenis_kelamin' => $profil->jenis_kelamin?->value,
            'label_jenis_kelamin' => $profil->jenis_kelamin?->label(),
            'label_identitas' => $profil->jenis_peserta->labelIdentitas(),
            'nomor_identitas' => $profil->nomor_identitas,
            'ktm_url' => filled($profil->lokasi_ktm) ? '/media-privat/'.$profil->lokasi_ktm : null,
            'punya_ktm' => filled($profil->lokasi_ktm),
            'fakultas_id' => $profil->fakultas_id,
            'fakultas' => $profil->fakultas?->nama,
            'program_studi_id' => $profil->program_studi_id,
            'program_studi' => $profil->programStudi?->nama,
            'tahun_mulai' => $profil->tahun_mulai,
        ];
    }
}
