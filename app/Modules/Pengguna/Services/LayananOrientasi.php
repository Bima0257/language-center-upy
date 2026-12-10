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
            'fakultas' => $this->fakultasRepo->semuaAktifBerurutan(),
            'programStudi' => $this->programStudiRepo->semuaAktifBerurutan(),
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
            'profil' => $profil ? [
                'jenis_peserta' => $profil->jenis_peserta->value,
                'nomor_identitas' => $profil->nomor_identitas,
                'institusi' => $profil->institusi,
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
        unset($data['foto']);

        DB::transaction(function () use ($pengguna, $data, $foto): void {
            $penggunaTerkunci = $this->penggunaRepo->temukanUntukUpdate($pengguna->id);

            $this->terapkanIdentitas($penggunaTerkunci, $data);

            if ($foto instanceof UploadedFile) {
                try {
                    $this->layananProfil->perbaruiFoto($penggunaTerkunci, $foto);
                } catch (PesanPenggunaException $exception) {
                    throw ValidationException::withMessages([
                        'foto' => $exception->getMessage(),
                    ]);
                }
            }
        });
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

        if ($profil?->identitas_terkunci_pada !== null
            && $nomorIdentitas !== $profil->nomor_identitas) {
            throw ValidationException::withMessages([
                'nomor_identitas' => 'Nomor identitas tidak dapat diubah setelah pendaftaran disetujui. Hubungi admin.',
            ]);
        }

        $dataProfil = [
            'nomor_identitas' => $nomorIdentitas,
            'institusi' => $jenisPeserta->memerlukanInstitusi()
                ? ($data['institusi'] ?? $profil?->institusi)
                : null,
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
        if (! $pengguna->sudahMemakaiUjian()) {
            return;
        }

        $profil = $pengguna->loadMissing('profilPeserta')->profilPeserta;

        if ($profil === null) {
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
