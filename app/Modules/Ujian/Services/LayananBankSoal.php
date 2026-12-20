<?php

namespace App\Modules\Ujian\Services;

use App\Exceptions\PesanPenggunaException;
use App\Models\BankSoal;
use App\Models\Pengguna;
use App\Modules\DataInduk\Repositories\Contracts\ProgramTesRepositoryInterface;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\Ujian\Repositories\Contracts\BankSoalRepositoryInterface;
use Illuminate\Validation\ValidationException;
use Mews\Purifier\Facades\Purifier;

class LayananBankSoal
{
    public function __construct(
        private BankSoalRepositoryInterface $bankSoalRepo,
        private ProgramTesRepositoryInterface $programTesRepo,
        private IdentityContract $identity,
    ) {}

    public function dataDaftar(?string $programTesId = null): array
    {
        return [
            'bankSoal' => $this->bankSoalRepo->semuaDenganProgramTesDanJumlah($programTesId),
            'programTes' => $this->programTesRepo->semuaAktifBerurutan(),
        ];
    }

    public function simpan(array $validated): void
    {
        $this->pastikanProgramTesAktif($validated['program_tes_id']);

        $bankSoal = $this->bankSoalRepo->create($this->bersihkan($validated));

        activity()
            ->performedOn($bankSoal)
            ->event('created')
            ->withProperties([
                'nama' => $bankSoal->nama,
                'program_tes_id' => $bankSoal->program_tes_id,
            ])
            ->log('Bank soal dibuat');
    }

    public function perbarui(BankSoal $bankSoal, array $validated): void
    {
        if (! $this->adalahSuperadmin() && $this->bankSoalRepo->digunakanDalamUjianBerskor($bankSoal->id)) {
            throw ValidationException::withMessages([
                'bank_soal_id' => 'Bank soal tidak bisa diubah karena ujian yang menggunakan bank soal ini sudah memiliki skor peserta.',
            ]);
        }

        $programTesId = $validated['program_tes_id'];

        if ($programTesId !== $bankSoal->program_tes_id) {
            $this->pastikanProgramTesAktif($programTesId);

            if ($bankSoal->soal()->exists()
                || $bankSoal->partSoal()->exists()
                || $bankSoal->materiSoal()->exists()
                || $bankSoal->partUjian()->exists()) {
                throw ValidationException::withMessages([
                    'program_tes_id' => 'Bank soal tidak bisa dipindahkan ke program tes lain karena masih memiliki soal, part soal, materi, atau digunakan di ujian.',
                ]);
            }
        }

        $this->bankSoalRepo->update($bankSoal, $this->bersihkan($validated));

        activity()
            ->performedOn($bankSoal)
            ->event('updated')
            ->withProperties([
                'changed_fields' => array_keys($validated),
                'nama' => $bankSoal->nama,
            ])
            ->log('Bank soal diperbarui');
    }

    public function hapus(BankSoal $bankSoal): void
    {
        if ($bankSoal->soal()->exists()
            || $bankSoal->partSoal()->exists()
            || $bankSoal->materiSoal()->exists()
            || $this->bankSoalRepo->digunakanDalamUjian($bankSoal->id)) {
            throw new PesanPenggunaException('Bank soal tidak bisa dihapus karena masih memiliki soal, part soal, materi, atau digunakan di ujian.');
        }

        $this->bankSoalRepo->delete($bankSoal);

        activity()
            ->performedOn($bankSoal)
            ->event('deleted')
            ->withProperties([
                'nama' => $bankSoal->nama,
                'program_tes_id' => $bankSoal->program_tes_id,
            ])
            ->log('Bank soal dihapus');
    }

    private function bersihkan(array $data): array
    {
        $data['deskripsi'] = $data['deskripsi'] ?? null;
        if ($data['deskripsi']) {
            $data['deskripsi'] = Purifier::clean($data['deskripsi']);
        }

        return $data;
    }

    private function pastikanProgramTesAktif(string $programTesId): void
    {
        $programTes = $this->programTesRepo->find($programTesId);

        if ($programTes === null || ! $programTes->aktif) {
            throw ValidationException::withMessages([
                'program_tes_id' => 'Program tes tidak aktif atau tidak ditemukan.',
            ]);
        }
    }

    private function adalahSuperadmin(): bool
    {
        $pengguna = auth()->user();

        return $pengguna instanceof Pengguna && $this->identity->userHasRole($pengguna, 'superadmin');
    }
}
