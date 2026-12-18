<?php

namespace App\Modules\Pengguna\Providers;

use App\Modules\Pengguna\Repositories\Contracts\KodeVerifikasiEmailRepositoryInterface;
use App\Modules\Pengguna\Repositories\Contracts\PenggunaRepositoryInterface;
use App\Modules\Pengguna\Repositories\KodeVerifikasiEmailRepository;
use App\Modules\Pengguna\Repositories\PenggunaRepository;
use Illuminate\Support\ServiceProvider;

class PenggunaModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PenggunaRepositoryInterface::class, PenggunaRepository::class);
        $this->app->bind(KodeVerifikasiEmailRepositoryInterface::class, KodeVerifikasiEmailRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
