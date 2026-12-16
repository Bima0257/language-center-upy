<?php

namespace App\Modules\Pengguna\Services;

use App\Enums\JenisPeserta;
use App\Exceptions\PesanPenggunaException;
use App\Models\Pengguna;
use App\Modules\DataInduk\Repositories\Contracts\FakultasRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\ProgramStudiRepositoryInterface;
use App\Modules\Pengguna\Repositories\Contracts\PenggunaRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LayananOrientasi
{
    public function __construct(
        private PenggunaRepositoryInterface $penggunaRepo,
        private FakultasRepositoryInterface $fakultasRepo,
        private ProgramStudiRepositoryInterface $programStudiRepo,
        private LayananProfil $layananProfil,
    ) {}

    public function dataVerifikasiIdentitas(Pengguna $pengguna): array
    {
        $profil = $pengguna->profilPeserta;
        $jenisPeserta = $profil !== null ? $profil->jenis_peserta : JenisPeserta::MAHASISWA;

        return [
            'pengguna' => $pengguna,
            'fakultas' => $this->fakultasRepo->semuaBerurutan()
                ->filter(fn ($item): bool => $item->aktif || $item->id === $profil?->fakultas_id)
                ->values(),
            'programStudi' => $this->programStudiRepo->semuaBerurutan()
                ->filter(fn ($item): bool => $item->aktif || $item->id === $profil?->program_studi_id)
                ->values(),
            'jenisPeserta' => $jenisPeserta->value,
            'opsiJenisPeserta' => collect(JenisPeserta::cases())
                ->map(fn (JenisPeserta $jenis): array => [
                    'value' => $jenis->value,
                    'label' => $jenis->label(),
                    'label_identitas' => $jenis->labelIdentitas(),
                ])
                ->all(),
            'bisaPilihJenis' => $profil === null,
            'prodiTerkunci' => $profil !== null && $pengguna->sudahMemakaiUjian(),
            'identitasTerkunci' => $profil?->identitas_terkunci_pada !== null,
            'fotoUrl' => filled($pengguna->foto) ? '/media/'.$pengguna->foto : null,
            'ktmUrl' => filled($profil?->lokasi_ktm) ? '/media-privat/'.$profil->lokasi_ktm : null,
            'profil' => $profil ? [
                'jenis_peserta' => $profil->jenis_peserta->value,
                'jenis_kelamin' => $profil->jenis_kelamin?->value,
                'nomor_identitas' => $profil->nomor_identitas,
                'fakultas_id' => $profil->fakultas_id,
                'program_studi_id' => $profil->program_studi_id,
                'tahun_mulai' => $profil->tahun_mulai,
            ] : null,
        ];
    }

    public function unggahIdentitas(
        Pengguna $pengguna,
        array $data,
    ): void {
        $foto = $data['foto'] ?? null;
        $ktm = $data['ktm'] ?? null;
        unset($data['foto'], $data['ktm']);

        $fileLama = [];
        $fileBaru = [];

        try {
            DB::transaction(function () use ($pengguna, $data, $foto, $ktm, &$fileLama, &$fileBaru): void {
                $penggunaTerkunci = $this->penggunaRepo->temukanUntukUpdate($pengguna->id);

                $this->terapkanIdentitas($penggunaTerkunci, $data);

                if ($foto instanceof UploadedFile) {
                    $pathLama = $penggunaTerkunci->foto;

                    try {
                        $pathBaru = $this->layananProfil->perbaruiFoto($penggunaTerkunci, $foto, false);
                    } catch (PesanPenggunaException $exception) {
                        throw ValidationException::withMessages([
                            'foto' => $exception->getMessage(),
                        ]);
                    }

                    if (filled($pathLama) && $pathLama !== $pathBaru) {
                        $fileLama[] = ['disk' => 'public', 'path' => $pathLama];
                    }
                    $fileBaru[] = ['disk' => 'public', 'path' => $pathBaru];
                }

                if ($ktm instanceof UploadedFile) {
                    $profil = $penggunaTerkunci->loadMissing('profilPeserta')->profilPeserta;
                    $pathLama = $profil?->lokasi_ktm;

                    try {
                        $pathBaru = $this->layananProfil->perbaruiKtm($penggunaTerkunci, $ktm, false);
                    } catch (PesanPenggunaException $exception) {
                        throw ValidationException::withMessages([
                            'ktm' => $exception->getMessage(),
                        ]);
                    }

                    if (filled($pathLama) && $pathLama !== $pathBaru) {
                        $fileLama[] = ['disk' => 'local', 'path' => $pathLama];
                    }
                    $fileBaru[] = ['disk' => 'local', 'path' => $pathBaru];
                }
            });
        } catch (\Throwable $exception) {
            foreach ($fileBaru as $berkas) {
                Storage::disk($berkas['disk'])->delete($berkas['path']);
            }

            throw $exception;
        }

        foreach ($fileLama as $berkas) {
            Storage::disk($berkas['disk'])->delete($berkas['path']);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function terapkanIdentitas(Pengguna $pengguna, array $data): void
    {
        $this->pastikanProdiTidakBerubahSaatTerkunci($pengguna, $data);

        $profil = $pengguna->profilPeserta;
        $jenisPeserta = $profil !== null
            ? $profil->jenis_peserta
            : (JenisPeserta::tryFrom((string) ($data['jenis_peserta'] ?? '')) ?? JenisPeserta::MAHASISWA);
        $memerlukanAkademik = $jenisPeserta->memerlukanAkademik();

        $nomorIdentitas = $data['nomor_identitas'] ?? $profil?->nomor_identitas;
        $identitasTerkunci = $profil !== null
            && ($profil->identitas_terkunci_pada !== null || $pengguna->sudahMemakaiUjian());

        if ($identitasTerkunci && $nomorIdentitas !== $profil->nomor_identitas) {
            throw ValidationException::withMessages([
                'nomor_identitas' => 'Nomor identitas tidak dapat diubah setelah pendaftaran disetujui. Hubungi admin.',
            ]);
        }

        if ($identitasTerkunci) {
            $errorTerkunci = [];

            if (array_key_exists('jenis_kelamin', $data)
                && ($data['jenis_kelamin'] ?? null) !== $profil->jenis_kelamin?->value) {
                $errorTerkunci['jenis_kelamin'] = 'Jenis kelamin tidak dapat diubah setelah pendaftaran disetujui. Hubungi admin.';
            }

            $tahunBaru = $data['tahun_mulai'] ?? $profil->tahun_mulai;
            $tahunBaru = filled($tahunBaru) ? (int) $tahunBaru : null;

            if ($jenisPeserta->memerlukanTahun() && $tahunBaru !== $profil->tahun_mulai) {
                $errorTerkunci['tahun_mulai'] = 'Tahun angkatan tidak dapat diubah setelah pendaftaran disetujui. Hubungi admin.';
            }

            if ($errorTerkunci !== []) {
                throw ValidationException::withMessages($errorTerkunci);
            }
        }

        $dataProfil = [
            'jenis_kelamin' => $data['jenis_kelamin'] ?? $profil?->jenis_kelamin?->value,
            'nomor_identitas' => $nomorIdentitas,
            'fakultas_id' => $memerlukanAkademik ? ($data['fakultas_id'] ?? null) : null,
            'program_studi_id' => $memerlukanAkademik ? ($data['program_studi_id'] ?? null) : null,
            'tahun_mulai' => $jenisPeserta->memerlukanTahun()
                ? ($data['tahun_mulai'] ?? $profil?->tahun_mulai)
                : null,
        ];

        if ($profil === null) {
            $dataProfil['jenis_peserta'] = $jenisPeserta->value;
        }

        $this->penggunaRepo->perbaruiProfilPeserta($pengguna, $dataProfil);
        $this->penggunaRepo->sinkronkanProgramStudi(
            $pengguna,
            $memerlukanAkademik ? $dataProfil['program_studi_id'] : null,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function pastikanProdiTidakBerubahSaatTerkunci(Pengguna $pengguna, array $data): void
    {
        $profil = $pengguna->loadMissing('profilPeserta')->profilPeserta;

        if ($profil === null) {
            return;
        }

        if (! $pengguna->sudahMemakaiUjian() && $profil->identitas_terkunci_pada === null) {
            return;
        }

        $prodiBaru = array_key_exists('program_studi_id', $data)
            ? $data['program_studi_id']
            : $profil->program_studi_id;
        $fakultasBaru = array_key_exists('fakultas_id', $data)
            ? $data['fakultas_id']
            : $profil->fakultas_id;

        if ($prodiBaru !== $profil->program_studi_id || $fakultasBaru !== $profil->fakultas_id) {
            throw new PesanPenggunaException('Program studi tidak dapat diubah setelah pendaftaran disetujui atau ujian diikuti. Hubungi admin.');
        }
    }
}
