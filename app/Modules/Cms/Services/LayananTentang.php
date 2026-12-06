<?php

namespace App\Modules\Cms\Services;

use App\Models\TentangKami;
use App\Modules\Cms\Repositories\Contracts\TentangKamiRepositoryInterface;
use App\Services\ImageCompressionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mews\Purifier\Facades\Purifier;

class LayananTentang
{
    private const DIREKTORI_GAMBAR = 'tentang-kami';

    public function __construct(
        private TentangKamiRepositoryInterface $tentangRepo,
        private ImageCompressionService $imageCompression,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function data(): ?array
    {
        $tentang = $this->tentangRepo->pertama();

        return $tentang === null ? null : $this->dataTentang($tentang);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function dataAktif(): ?array
    {
        $tentang = $this->tentangRepo->pertama();

        if ($tentang === null || ! $tentang->aktif) {
            return null;
        }

        return $this->dataTentang($tentang);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpanAtauPerbarui(
        array $data,
        ?UploadedFile $gambar,
        bool $hapusGambar = false,
    ): TentangKami {
        $data['deskripsi'] = Purifier::clean((string) ($data['deskripsi'] ?? ''));
        unset($data['hapus_gambar']);
        $tentang = $this->tentangRepo->pertama();
        $pathGambarBaru = $gambar !== null
            ? $this->imageCompression->storeCompressed($gambar, self::DIREKTORI_GAMBAR)
            : null;
        $pathGambarLama = $tentang?->gambar;

        try {
            $tentang = DB::transaction(function () use ($tentang, $data, $pathGambarBaru, $hapusGambar): TentangKami {
                if ($pathGambarBaru !== null) {
                    $data['gambar'] = $pathGambarBaru;
                } elseif ($hapusGambar) {
                    $data['gambar'] = null;
                }

                if ($tentang === null) {
                    $tentangBaru = $this->tentangRepo->simpan($data);
                    $event = 'tentang_created';
                    $changedFields = array_keys($data);
                } else {
                    $tentangBaru = $this->tentangRepo->perbarui($tentang, $data);
                    $event = 'tentang_updated';
                    $changedFields = array_values(array_diff(
                        array_keys($tentang->getChanges()),
                        ['updated_at'],
                    ));
                }

                activity()
                    ->performedOn($tentangBaru)
                    ->event($event)
                    ->withProperties([
                        'id' => $tentangBaru->id,
                        'judul' => $tentangBaru->judul,
                        'changed_fields' => $changedFields,
                    ])
                    ->log($event === 'tentang_created'
                        ? 'Konten Tentang dibuat'
                        : 'Konten Tentang diperbarui');

                return $tentangBaru;
            });
        } catch (\Throwable $exception) {
            if ($pathGambarBaru !== null) {
                Storage::disk('public')->delete($pathGambarBaru);
            }

            throw $exception;
        }

        if (filled($pathGambarLama) && $pathGambarLama !== $tentang->gambar) {
            Storage::disk('public')->delete($pathGambarLama);
        }

        return $tentang;
    }

    /**
     * @return array<string, mixed>
     */
    private function dataTentang(TentangKami $tentang): array
    {
        return [
            'id' => $tentang->id,
            'judul' => $tentang->judul,
            'deskripsi' => $tentang->deskripsi,
            'poin' => $this->dataPoin($tentang),
            'gambar_url' => filled($tentang->gambar)
                ? Storage::disk('public')->url($tentang->gambar)
                : null,
            'teks_alternatif' => $tentang->teks_alternatif,
            'aktif' => $tentang->aktif,
        ];
    }

    /**
     * @return array<int, array{judul: string, deskripsi: string|null}>
     */
    private function dataPoin(TentangKami $tentang): array
    {
        return collect($tentang->poin ?? [])
            ->filter(fn (mixed $poin): bool => is_array($poin))
            ->map(function (array $poin): array {
                $judul = trim((string) ($poin['judul'] ?? ''));
                $deskripsi = trim((string) ($poin['deskripsi'] ?? ''));

                return [
                    'judul' => $judul,
                    'deskripsi' => $deskripsi === '' ? null : $deskripsi,
                ];
            })
            ->filter(fn (array $poin): bool => $poin['judul'] !== '')
            ->values()
            ->all();
    }
}
