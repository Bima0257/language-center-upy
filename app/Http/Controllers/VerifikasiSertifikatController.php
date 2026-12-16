<?php

namespace App\Http\Controllers;

use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;
use App\Modules\DataInduk\Services\LayananSertifikat;
use Inertia\Inertia;
use Inertia\Response;

class VerifikasiSertifikatController extends Controller
{
    public function __construct(
        private SertifikatRepositoryInterface $sertifikatRepo,
        private LayananSertifikat $layananSertifikat,
    ) {}

    public function scan(): Response
    {
        return Inertia::render('Sertifikat/Scan/index');
    }

    public function show(string $token): Response
    {
        $sertifikat = $this->sertifikatRepo->temukanDenganToken($token);

        abort_if($sertifikat === null, 404);

        return Inertia::render('Sertifikat/Verifikasi/index', [
            'sertifikat' => $this->layananSertifikat->dataVerifikasi($sertifikat),
        ]);
    }
}
