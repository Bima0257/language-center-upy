<?php

use App\Modules\Cms\Controllers\HeroCarouselController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'route.permission'])
    ->prefix('admin/cms/hero-carousel')
    ->name('admin.cms.hero-carousel.')
    ->group(function (): void {
        Route::get('/', [HeroCarouselController::class, 'index'])->name('daftar');
        Route::post('/', [HeroCarouselController::class, 'simpan'])->name('simpan');
        Route::post('/urutkan', [HeroCarouselController::class, 'urutkan'])->name('urutkan');
        Route::put('/{slideHero}', [HeroCarouselController::class, 'perbarui'])
            ->whereUuid('slideHero')
            ->name('perbarui');
        Route::delete('/{slideHero}', [HeroCarouselController::class, 'hapus'])
            ->whereUuid('slideHero')
            ->name('hapus');
    });
