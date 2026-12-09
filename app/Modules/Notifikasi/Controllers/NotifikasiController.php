<?php

namespace App\Modules\Notifikasi\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Modules\Notifikasi\Services\LayananNotifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotifikasiController extends Controller
{
    public function __construct(
        private LayananNotifikasi $layananNotifikasi,
    ) {}

    public function index(Request $request): Response
    {
        $pengguna = $this->penggunaDariRequest($request);
        $status = $request->query('status') === 'belum' ? 'belum' : 'semua';

        return Inertia::render('Notifikasi/index', $this->layananNotifikasi->daftar(
            $pengguna,
            ['status' => $status],
        ));
    }

    public function ringkasan(Request $request): JsonResponse
    {
        return response()->json($this->layananNotifikasi->ringkasan(
            $this->penggunaDariRequest($request),
        ));
    }

    public function baca(Request $request, string $notifikasi): JsonResponse|RedirectResponse
    {
        $ditemukan = $this->layananNotifikasi->tandaiDibaca(
            $this->penggunaDariRequest($request),
            $notifikasi,
        );

        abort_unless($ditemukan, 404);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok']);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function bacaSemua(Request $request): JsonResponse|RedirectResponse
    {
        $jumlah = $this->layananNotifikasi->tandaiSemuaDibaca(
            $this->penggunaDariRequest($request),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'jumlah' => $jumlah,
            ]);
        }

        return back()->with('success', $jumlah > 0
            ? "{$jumlah} notifikasi ditandai sudah dibaca."
            : 'Tidak ada notifikasi yang belum dibaca.');
    }

    private function penggunaDariRequest(Request $request): Pengguna
    {
        $pengguna = $request->user();

        abort_unless($pengguna instanceof Pengguna, 403);

        return $pengguna;
    }
}
