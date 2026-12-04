<?php

namespace App\Modules\PendaftaranUjian\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Modules\PendaftaranUjian\Services\LayananRiwayatPeserta;
use Illuminate\Http\JsonResponse;

class RiwayatPesertaController extends Controller
{
    public function __construct(
        private LayananRiwayatPeserta $layananRiwayatPeserta,
    ) {}

    public function show(Pengguna $pengguna): JsonResponse
    {
        return response()->json($this->layananRiwayatPeserta->data($pengguna));
    }
}
