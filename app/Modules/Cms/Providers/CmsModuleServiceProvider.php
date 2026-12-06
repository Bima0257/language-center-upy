<?php

namespace App\Modules\Cms\Providers;

use App\Modules\Cms\Repositories\CmsUrutanRepository;
use App\Modules\Cms\Repositories\Contracts\CmsUrutanRepositoryInterface;
use App\Modules\Cms\Repositories\Contracts\FaqRepositoryInterface;
use App\Modules\Cms\Repositories\Contracts\KeunggulanPlatformRepositoryInterface;
use App\Modules\Cms\Repositories\Contracts\KontakRepositoryInterface;
use App\Modules\Cms\Repositories\Contracts\LangkahAlurTesRepositoryInterface;
use App\Modules\Cms\Repositories\Contracts\PesanKontakRepositoryInterface;
use App\Modules\Cms\Repositories\Contracts\SlideHeroRepositoryInterface;
use App\Modules\Cms\Repositories\Contracts\TentangKamiRepositoryInterface;
use App\Modules\Cms\Repositories\Contracts\VisiMisiRepositoryInterface;
use App\Modules\Cms\Repositories\FaqRepository;
use App\Modules\Cms\Repositories\KeunggulanPlatformRepository;
use App\Modules\Cms\Repositories\KontakRepository;
use App\Modules\Cms\Repositories\LangkahAlurTesRepository;
use App\Modules\Cms\Repositories\PesanKontakRepository;
use App\Modules\Cms\Repositories\SlideHeroRepository;
use App\Modules\Cms\Repositories\TentangKamiRepository;
use App\Modules\Cms\Repositories\VisiMisiRepository;
use Illuminate\Support\ServiceProvider;

class CmsModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CmsUrutanRepositoryInterface::class, CmsUrutanRepository::class);
        $this->app->bind(SlideHeroRepositoryInterface::class, SlideHeroRepository::class);
        $this->app->bind(LangkahAlurTesRepositoryInterface::class, LangkahAlurTesRepository::class);
        $this->app->bind(FaqRepositoryInterface::class, FaqRepository::class);
        $this->app->bind(KeunggulanPlatformRepositoryInterface::class, KeunggulanPlatformRepository::class);
        $this->app->bind(TentangKamiRepositoryInterface::class, TentangKamiRepository::class);
        $this->app->bind(VisiMisiRepositoryInterface::class, VisiMisiRepository::class);
        $this->app->bind(KontakRepositoryInterface::class, KontakRepository::class);
        $this->app->bind(PesanKontakRepositoryInterface::class, PesanKontakRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
