<?php

namespace App\Http\Middleware;

use App\Enums\StatusSesi;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureExamSessionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $sesiUjian = $request->route('sesiUjian');

        if (! $sesiUjian || $sesiUjian->pengguna_id !== $request->user()->id) {
            abort(403, __('auth.unauthorized'));
        }

        if ($sesiUjian->status !== StatusSesi::IN_PROGRESS) {
            $dihentikan = $sesiUjian->status === StatusSesi::TERMINATED;
            $pesan = $dihentikan
                ? 'Sesi ujian dihentikan oleh pengawas.'
                : 'Sesi ujian sudah tidak aktif.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $pesan,
                    'sesi_aktif' => false,
                    'status_sesi' => $sesiUjian->status->value,
                    'dihentikan' => $dihentikan,
                    'alasan_penghentian' => $dihentikan ? $sesiUjian->alasan_penghentian : null,
                ], 409);
            }

            if (! $dihentikan && $sesiUjian->status === StatusSesi::SUBMITTED) {
                return to_route('ujian.hasil', $sesiUjian->id)
                    ->with('success', 'Ujian sudah disubmit sebelumnya.');
            }

            $pesanDasbor = $dihentikan && filled($sesiUjian->alasan_penghentian)
                ? "{$pesan} Alasan: {$sesiUjian->alasan_penghentian}"
                : $pesan;

            return to_route('dasbor')
                ->with('error', $pesanDasbor);
        }

        return $next($request);
    }
}
