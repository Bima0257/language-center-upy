<?php

namespace App\Modules\PelaksanaanUjian\Providers;

use App\Modules\PelaksanaanUjian\Repositories\Contracts\JawabanRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\PemutaranAudioSesiRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiPartUjianRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\JawabanRepository;
use App\Modules\PelaksanaanUjian\Repositories\PemutaranAudioSesiRepository;
use App\Modules\PelaksanaanUjian\Repositories\SesiPartUjianRepository;
use App\Modules\PelaksanaanUjian\Repositories\SesiUjianRepository;
use Illuminate\Support\ServiceProvider;

class PelaksanaanUjianModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SesiUjianRepositoryInterface::class, SesiUjianRepository::class);
        $this->app->bind(SesiPartUjianRepositoryInterface::class, SesiPartUjianRepository::class);
        $this->app->bind(JawabanRepositoryInterface::class, JawabanRepository::class);
        $this->app->bind(PemutaranAudioSesiRepositoryInterface::class, PemutaranAudioSesiRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
