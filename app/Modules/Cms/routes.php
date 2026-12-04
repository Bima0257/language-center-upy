<?php

use App\Modules\Cms\Controllers\HeroCarouselController;
use App\Modules\Cms\Controllers\LangkahAlurTesController;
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

Route::middleware(['auth', 'route.permission'])
    ->prefix('admin/cms/alur-tes')
    ->name('admin.cms.alur-tes.')
    ->group(function (): void {
        Route::get('/', [LangkahAlurTesController::class, 'index'])->name('daftar');
        Route::post('/', [LangkahAlurTesController::class, 'simpan'])->name('simpan');
        Route::post('/urutkan', [LangkahAlurTesController::class, 'urutkan'])->name('urutkan');
        Route::put('/{langkahAlurTes}', [LangkahAlurTesController::class, 'perbarui'])
            ->whereUuid('langkahAlurTes')
            ->name('perbarui');
        Route::delete('/{langkahAlurTes}', [LangkahAlurTesController::class, 'hapus'])
            ->whereUuid('langkahAlurTes')
            ->name('hapus');
    });
