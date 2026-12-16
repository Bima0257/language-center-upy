<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterCatatanAktivitasRequest;
use App\Models\Pengguna;
use App\Modules\Identity\Services\LayananCatatanAktivitas;
use Inertia\Inertia;
use Inertia\Response;

class CatatanAktivitasController extends Controller
{
    public function __construct(
        private LayananCatatanAktivitas $layananCatatanAktivitas,
    ) {}

    public function index(FilterCatatanAktivitasRequest $request): Response
    {
        $pengguna = $request->user();
        $sertakanSuperadmin = $pengguna instanceof Pengguna && $pengguna->hasRole('superadmin');

        return Inertia::render(
            'Admin/CatatanAktivitas/index',
            $this->layananCatatanAktivitas->data($request->validated(), $sertakanSuperadmin),
        );
    }
}
