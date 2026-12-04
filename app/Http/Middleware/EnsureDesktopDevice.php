<?php

namespace App\Http\Middleware;

use App\Models\SesiUjian;
use App\Modules\PelaksanaanUjian\Services\DetektorPerangkat;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDesktopDevice
{
    private const PESAN = 'Ujian resmi hanya dapat dikerjakan dari laptop atau komputer. HP dan tablet tidak diperbolehkan.';

    public function __construct(
        private DetektorPerangkat $detektor,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $sesiUjian = $request->route('sesiUjian');

        if (! $sesiUjian instanceof SesiUjian) {
            return $next($request);
        }

        if ($sesiUjian->slot_ujian_id === null) {
            return $next($request);
        }

        $perangkatSesi = $sesiUjian->jenis_perangkat;
        $perangkatRequest = $this->detektor->jenis($request);

        if ($perangkatRequest === 'desktop' && ! in_array($perangkatSesi, ['mobile', 'tablet'], true)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => self::PESAN], 403);
        }

        return to_route('dasbor')->with('error', self::PESAN);
    }
}
