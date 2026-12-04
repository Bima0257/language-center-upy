<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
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
    ) {}

    public function serve(Request $request, string $path): Response
    {
        return $this->responDariDisk(Storage::disk('public'), $path);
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

        $adalahAdmin = $pengguna->hasAnyRole(['admin', 'superadmin']);

        if (str_starts_with($path, 'payments/')) {
            $pendaftaran = $this->pendaftaranRepo->temukanDenganBuktiPembayaran($path);

            abort_if($pendaftaran === null, 404);
            abort_unless($adalahAdmin || $pendaftaran->pengguna_id === $pengguna->id, 403);
        } elseif (str_starts_with($path, 'selfies/')) {
            $sesi = $this->sesiRepo->temukanDenganSwafoto($path);

            abort_if($sesi === null, 404);
            abort_unless(
                $adalahAdmin || $pengguna->hasRole('pengawas') || $sesi->pengguna_id === $pengguna->id,
                403,
            );
        } else {
            abort(404);
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            $disk = Storage::disk('public');
        }

        return $this->responDariDisk($disk, $path);
    }

    private function responDariDisk(FilesystemAdapter $disk, string $path): Response
    {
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

        return $disk->response($path);
    }
}
