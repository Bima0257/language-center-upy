<?php

namespace App\Modules\Cms\Providers;

use App\Modules\Cms\Repositories\Contracts\LangkahAlurTesRepositoryInterface;
use App\Modules\Cms\Repositories\Contracts\SlideHeroRepositoryInterface;
use App\Modules\Cms\Repositories\LangkahAlurTesRepository;
use App\Modules\Cms\Repositories\SlideHeroRepository;
use Illuminate\Support\ServiceProvider;

class CmsModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SlideHeroRepositoryInterface::class, SlideHeroRepository::class);
        $this->app->bind(LangkahAlurTesRepositoryInterface::class, LangkahAlurTesRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
