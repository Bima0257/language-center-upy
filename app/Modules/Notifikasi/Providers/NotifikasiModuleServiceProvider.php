<?php

namespace App\Modules\Notifikasi\Providers;

use App\Modules\Notifikasi\Repositories\Contracts\NotifikasiRepositoryInterface;
use App\Modules\Notifikasi\Repositories\NotifikasiRepository;
use Illuminate\Support\ServiceProvider;

class NotifikasiModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(NotifikasiRepositoryInterface::class, NotifikasiRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
