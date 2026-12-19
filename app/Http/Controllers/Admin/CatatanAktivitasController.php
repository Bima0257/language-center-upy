<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterCatatanAktivitasRequest;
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
        return Inertia::render(
            'Admin/CatatanAktivitas/index',
            $this->layananCatatanAktivitas->data($request->validated()),
        );
    }
}
