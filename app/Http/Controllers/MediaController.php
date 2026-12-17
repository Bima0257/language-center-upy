<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\ProfilPeserta;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\PendaftaranUjian\Repositories\Contracts\PendaftaranUjianRepositoryInterface;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    public function __construct(
        private PendaftaranUjianRepositoryInterface $pendaftaranRepo,
        private SesiUjianRepositoryInterface $sesiRepo,
        private IdentityContract $identity,
    ) {}

    public function serve(Request $request, string $path): Response
    {
        return $this->responDariDisk(Storage::disk('public'), $path, $request, true);
    }

    public function servePrivate(Request $request, string $path): Response
    {
        $path = ltrim($path, '/');

        if (str_contains($path, '..')) {
            abort(404);
        }

        /** @var Pengguna|null $pengguna */
        $pengguna = $request->user();

        if (! $pengguna instanceof Pengguna) {
            abort(403);
        }

        if (str_starts_with($path, 'payments/')) {
            $pendaftaran = $this->pendaftaranRepo->temukanDenganBuktiPembayaran($path);

            abort_if($pendaftaran === null, 404);

            $bolehLihatBukti = $pendaftaran->pengguna_id === $pengguna->id
                || $this->identity->userHasPermission($pengguna, 'admin.pendaftaran-ujian.approval')
                || $this->identity->userHasPermission($pengguna, 'admin.pendaftaran-ujian.peserta-semua');

            abort_unless($bolehLihatBukti, 403);
        } elseif (str_starts_with($path, 'selfies/')) {
            $sesi = $this->sesiRepo->temukanDenganSwafoto($path);

            abort_if($sesi === null, 404);

            $bolehLihatSelfie = $sesi->pengguna_id === $pengguna->id
                || $this->identity->userHasPermission($pengguna, 'pengawas.sesi.detail');

            abort_unless($bolehLihatSelfie, 403);
        } elseif (str_starts_with($path, 'ktm/')) {
            $profil = ProfilPeserta::query()->where('lokasi_ktm', $path)->first();

            abort_if($profil === null, 404);

            $bolehLihatKtm = $profil->pengguna_id === $pengguna->id
                || $this->identity->userHasPermission($pengguna, 'admin.identity.users.index')
                || $this->identity->userHasPermission($pengguna, 'admin.pendaftaran-ujian.approval')
                || $this->identity->userHasPermission($pengguna, 'admin.pendaftaran-ujian.peserta-semua');

            abort_unless($bolehLihatKtm, 403);
        } else {
            abort(404);
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            $disk = Storage::disk('public');
        }

        return $this->responDariDisk($disk, $path, $request);
    }

    private function responDariDisk(
        FilesystemAdapter $disk,
        string $path,
        ?Request $request = null,
        bool $cacheable = false,
    ): Response {
        if (str_contains($path, '..') || ! $disk->exists($path)) {
            abort(404);
        }

        $root = rtrim(str_replace('\\', '/', $disk->path('')), '/');
        $full = realpath($disk->path($path));

        if ($full === false) {
            abort(404);
        }

        $full = str_replace('\\', '/', $full);

        $rootWithSeparator = rtrim($root, '/').'/';
        if ($full !== $root && ! str_starts_with($full, $rootWithSeparator)) {
            abort(404);
        }

        if (! $cacheable) {
            return $disk->response($path);
        }

        $ukuran = @filesize($full);
        $waktuUbah = @filemtime($full);
        $response = response()->file($full);
        $response->setPrivate();
        $response->setMaxAge(3600);

        if ($waktuUbah !== false) {
            $response->setLastModified(\DateTimeImmutable::createFromFormat('U', (string) $waktuUbah));
        }

        $response->setEtag(md5(($ukuran === false ? 0 : $ukuran).'|'.($waktuUbah === false ? 0 : $waktuUbah).'|'.$full));

        if ($request !== null && $response->isNotModified($request)) {
            return $response;
        }

        return $response;
    }
}
