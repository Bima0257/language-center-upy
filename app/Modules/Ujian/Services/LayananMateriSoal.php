<?php

namespace App\Modules\Ujian\Services;

use App\Enums\JenisMedia;
use App\Exceptions\PesanPenggunaException;
use App\Models\MateriSoal;
use App\Models\MediaMateriSoal;
use App\Models\Pengguna;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\Ujian\Repositories\Contracts\BankSoalRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\MateriSoalRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\MediaMateriSoalRepositoryInterface;
use App\Services\AudioCompressionService;
use App\Services\ImageCompressionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mews\Purifier\Facades\Purifier;

class LayananMateriSoal
{
    public function __construct(
        private BankSoalRepositoryInterface $bankSoalRepo,
        private MateriSoalRepositoryInterface $materiSoalRepo,
        private MediaMateriSoalRepositoryInterface $mediaMateriSoalRepo,
        private LayananKebijakanMateriSoal $kebijakanMateri,
        private AudioCompressionService $audioCompression,
        private ImageCompressionService $imageCompression,
        private IdentityContract $identity,
    ) {}

    public function simpan(array $validated, ?Request $request): void
    {
        $storedFiles = [];

        try {
            DB::transaction(function () use ($validated, $request, &$storedFiles) {
                $this->pastikanBankBelumDikunci($validated['bank_soal_id'], 'ditambahkan');

                $materi = $this->materiSoalRepo->create([
                    'bank_soal_id' => $validated['bank_soal_id'],
                    'judul' => $this->bersihkanJudul($validated['judul']),
                    'isi_teks' => $this->bersihkanIsi($validated['isi_teks'] ?? null),
                ]);

                $storedFiles = array_merge(
                    $storedFiles,
                    $this->lampirkanMediaUnggahan($materi, $request, 'berkas_audio', 'berkas_gambar'),
                );

                $materiAkhir = $this->materiSoalRepo->find($materi->id);
                if ($materiAkhir === null) {
                    throw new PesanPenggunaException('Materi soal tidak ditemukan setelah disimpan.');
                }

                $this->kebijakanMateri->pastikanIsiMateri($materiAkhir, 'materi_soal');
            });
        } catch (\Throwable $e) {
            $this->hapusBerkasTersimpan($storedFiles);

            throw $e;
        }
    }

    public function perbarui(MateriSoal $materi, array $validated, ?Request $request): void
    {
        $storedFiles = [];
        $staleFiles = [];

        try {
            DB::transaction(function () use ($materi, $validated, $request, &$storedFiles, &$staleFiles) {
                $this->pastikanBankBelumDikunci($materi->bank_soal_id, 'diubah', true);

                $this->materiSoalRepo->update($materi, [
                    'judul' => $this->bersihkanJudul($validated['judul']),
                    'isi_teks' => $this->bersihkanIsi($validated['isi_teks'] ?? null),
                ]);

                if ($request !== null && $request->hasFile('berkas_audio')) {
                    $this->gantiMedia($materi, JenisMedia::AUDIO, $request->file('berkas_audio'), 'passages/audio', $this->audioCompression, $storedFiles, $staleFiles);
                }

                if ($request !== null && $request->hasFile('berkas_gambar')) {
                    $this->gantiMedia($materi, JenisMedia::IMAGE, $request->file('berkas_gambar'), 'passages/images', $this->imageCompression, $storedFiles, $staleFiles);
                }

                $materiAkhir = $this->materiSoalRepo->find($materi->id);
                if ($materiAkhir === null) {
                    throw new PesanPenggunaException('Materi soal tidak ditemukan setelah diperbarui.');
                }

                $this->kebijakanMateri->pastikanIsiMateri($materiAkhir, 'materi_soal');
                $this->kebijakanMateri->pastikanMateriMemenuhiSection($materiAkhir);
            });
        } catch (\Throwable $e) {
            $this->hapusBerkasTersimpan($storedFiles);

            throw $e;
        }

        $this->hapusBerkasLama($staleFiles, $materi->id);
    }

    public function hapus(MateriSoal $materi): void
    {
        $mediaFiles = $materi->mediaMateriSoal->pluck('lokasi_berkas')->all();

        DB::transaction(function () use ($materi): void {
            $this->pastikanBankBelumDikunci($materi->bank_soal_id, 'dihapus');

            if ($this->materiSoalRepo->memilikiSoal($materi->id)) {
                throw new PesanPenggunaException('Materi soal tidak bisa dihapus karena masih dipakai oleh soal.');
            }

            $this->materiSoalRepo->delete($materi);
        });

        $this->hapusBerkasLama($mediaFiles, $materi->id);
    }

    public function hapusMedia(MateriSoal $materi, string $jenisMedia): void
    {
        $this->pastikanBankBelumDikunci($materi->bank_soal_id, 'diubah', true);

        $jenis = JenisMedia::tryFrom($jenisMedia);

        if ($jenis === null) {
            throw (new ModelNotFoundException)->setModel(MediaMateriSoal::class, [$jenisMedia]);
        }

        $media = $this->mediaMateriSoalRepo->findForMateriAndJenis($materi, $jenis);
        if ($media === null) {
            throw (new ModelNotFoundException)->setModel(MediaMateriSoal::class, [$jenisMedia]);
        }

        $lokasiBerkas = $media->lokasi_berkas;

        DB::transaction(function () use ($media, $materi): void {
            $this->mediaMateriSoalRepo->delete($media);

            $materiAkhir = $this->materiSoalRepo->find($materi->id);
            if ($materiAkhir === null) {
                throw new PesanPenggunaException('Materi soal tidak ditemukan setelah media dihapus.');
            }

            $this->kebijakanMateri->pastikanIsiMateri($materiAkhir, 'materi_soal');
            $this->kebijakanMateri->pastikanMateriMemenuhiSection($materiAkhir);
        });

        $this->hapusBerkasLama([$lokasiBerkas], $materi->id);
    }

    /**
     * Simpan file audio/gambar dari request sebagai baris media materi soal.
     *
     * @return array<string> path file yang tersimpan di disk publik
     */
    public function lampirkanMediaUnggahan(MateriSoal $materi, ?Request $request, string $audioField, string $imageField): array
    {
        $storedFiles = [];

        try {
            if ($request !== null && $request->hasFile($audioField)) {
                $storedFiles[] = $this->buatMedia($materi, JenisMedia::AUDIO, $request->file($audioField), 'passages/audio', $this->audioCompression);
            }

            if ($request !== null && $request->hasFile($imageField)) {
                $storedFiles[] = $this->buatMedia($materi, JenisMedia::IMAGE, $request->file($imageField), 'passages/images', $this->imageCompression);
            }
        } catch (\Throwable $exception) {
            $this->hapusBerkasTersimpan($storedFiles);

            throw $exception;
        }

        return $storedFiles;
    }

    private function buatMedia(MateriSoal $materi, JenisMedia $jenis, UploadedFile $file, string $directory, AudioCompressionService|ImageCompressionService $compression): string
    {
        $lokasiBerkas = $this->simpanTerkompresi($file, $directory, $compression);

        $this->mediaMateriSoalRepo->create([
            'materi_soal_id' => $materi->id,
            'jenis_media' => $jenis,
            'lokasi_berkas' => $lokasiBerkas,
            'nama_asli' => $file->getClientOriginalName(),
            'tipe_mime' => $file->getMimeType(),
            'ukuran_bita' => Storage::disk('public')->size($lokasiBerkas),
            'urutan' => $jenis === JenisMedia::AUDIO ? 0 : 1,
        ]);

        return $lokasiBerkas;
    }

    private function gantiMedia(MateriSoal $materi, JenisMedia $jenis, UploadedFile $file, string $directory, AudioCompressionService|ImageCompressionService $compression, array &$storedFiles, array &$staleFiles): void
    {
        $existing = $materi->mediaMateriSoal->firstWhere('jenis_media', $jenis);

        if ($existing !== null) {
            $staleFiles[] = $existing->lokasi_berkas;
        }

        $lokasiBerkas = $this->simpanTerkompresi($file, $directory, $compression);
        $storedFiles[] = $lokasiBerkas;

        $this->mediaMateriSoalRepo->gantiDenganJenis($materi, $jenis, [
            'lokasi_berkas' => $lokasiBerkas,
            'nama_asli' => $file->getClientOriginalName(),
            'tipe_mime' => $file->getMimeType(),
            'ukuran_bita' => Storage::disk('public')->size($lokasiBerkas),
            'urutan' => $jenis === JenisMedia::AUDIO ? 0 : 1,
        ]);
    }

    private function simpanTerkompresi(UploadedFile $file, string $directory, AudioCompressionService|ImageCompressionService $compression): string
    {
        if ($compression instanceof ImageCompressionService) {
            return $compression->storeCompressed($file, $directory, 'public');
        }

        if (! config('audio.compress', false)) {
            return $file->store($directory, 'public');
        }

        $path = $file->store($directory, 'public');

        try {
            $compressedPath = $compression->compress('public', $path);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);

            throw $exception;
        }

        return $compressedPath ?? $path;
    }

    private function pastikanBankBelumDikunci(string $bankSoalId, string $aksi, bool $izinkanSuperadmin = false): void
    {
        if ($izinkanSuperadmin && $this->adalahSuperadmin()) {
            return;
        }

        if ($this->bankSoalRepo->digunakanDalamUjian($bankSoalId)) {
            throw new PesanPenggunaException("Materi soal tidak bisa {$aksi} karena bank soal sudah digunakan di ujian.");
        }
    }

    private function adalahSuperadmin(): bool
    {
        $pengguna = auth()->user();

        return $pengguna instanceof Pengguna && $this->identity->userHasRole($pengguna, 'superadmin');
    }

    /**
     * @param  array<string>  $files
     */
    private function hapusBerkasTersimpan(array $files): void
    {
        foreach ($files as $file) {
            Storage::disk('public')->delete($file);
        }
    }

    /**
     * @param  array<string>  $files
     */
    private function hapusBerkasLama(array $files, string $materiId): void
    {
        foreach ($files as $file) {
            if (! $this->mediaMateriSoalRepo->lokasiDigunakan($file, $materiId)) {
                Storage::disk('public')->delete($file);
            }
        }
    }

    private function bersihkanIsi(?string $isi): ?string
    {
        if ($isi === null || trim($isi) === '') {
            return null;
        }

        return Purifier::clean($isi);
    }

    private function bersihkanJudul(string $judul): string
    {
        $bersih = Purifier::clean($judul);

        if ($this->teksKosong($bersih)) {
            throw ValidationException::withMessages([
                'judul' => 'Judul materi soal wajib diisi.',
            ]);
        }

        return $bersih;
    }

    private function teksKosong(string $html): bool
    {
        $teks = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(str_replace("\u{00A0}", ' ', $teks)) === '';
    }
}
