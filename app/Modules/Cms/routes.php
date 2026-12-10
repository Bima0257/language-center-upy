<?php

use App\Modules\Cms\Controllers\FaqController;
use App\Modules\Cms\Controllers\HeroCarouselController;
use App\Modules\Cms\Controllers\KeunggulanController;
use App\Modules\Cms\Controllers\KontakController;
use App\Modules\Cms\Controllers\LangkahAlurTesController;
use App\Modules\Cms\Controllers\PesanKontakController;
use App\Modules\Cms\Controllers\TentangController;
use App\Modules\Cms\Controllers\VisiMisiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'route.permission'])
    ->prefix('admin/cms/hero-carousel')
    ->name('admin.cms.hero-carousel.')
    ->group(function (): void {
        Route::get('/', [HeroCarouselController::class, 'index'])->name('daftar');
        Route::post('/', [HeroCarouselController::class, 'simpan'])
            ->middleware('throttle:10,1')
            ->name('simpan');
        Route::post('/urutkan', [HeroCarouselController::class, 'urutkan'])->name('urutkan');
        Route::put('/{slideHero}', [HeroCarouselController::class, 'perbarui'])
            ->whereUuid('slideHero')
            ->middleware('throttle:10,1')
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

Route::middleware(['auth', 'route.permission'])
    ->prefix('admin/cms/faq')
    ->name('admin.cms.faq.')
    ->group(function (): void {
        Route::get('/', [FaqController::class, 'index'])->name('daftar');
        Route::post('/', [FaqController::class, 'simpan'])->name('simpan');
        Route::post('/urutkan', [FaqController::class, 'urutkan'])->name('urutkan');
        Route::put('/{faq}', [FaqController::class, 'perbarui'])
            ->whereUuid('faq')
            ->name('perbarui');
        Route::delete('/{faq}', [FaqController::class, 'hapus'])
            ->whereUuid('faq')
            ->name('hapus');
    });

Route::middleware(['auth', 'route.permission'])
    ->prefix('admin/cms/keunggulan')
    ->name('admin.cms.keunggulan.')
    ->group(function (): void {
        Route::get('/', [KeunggulanController::class, 'index'])->name('daftar');
        Route::post('/', [KeunggulanController::class, 'simpan'])->name('simpan');
        Route::post('/urutkan', [KeunggulanController::class, 'urutkan'])->name('urutkan');
        Route::put('/{keunggulan}', [KeunggulanController::class, 'perbarui'])
            ->whereUuid('keunggulan')
            ->name('perbarui');
        Route::delete('/{keunggulan}', [KeunggulanController::class, 'hapus'])
            ->whereUuid('keunggulan')
            ->name('hapus');
    });

Route::middleware(['auth', 'route.permission'])
    ->prefix('admin/cms/tentang')
    ->name('admin.cms.tentang.')
    ->group(function (): void {
        Route::get('/', [TentangController::class, 'index'])->name('daftar');
        Route::put('/', [TentangController::class, 'perbarui'])
            ->middleware('throttle:10,1')
            ->name('perbarui');
    });

Route::middleware(['auth', 'route.permission'])
    ->prefix('admin/cms/visi-misi')
    ->name('admin.cms.visi-misi.')
    ->group(function (): void {
        Route::get('/', [VisiMisiController::class, 'index'])->name('daftar');
        Route::put('/', [VisiMisiController::class, 'perbarui'])->name('perbarui');
    });

Route::middleware(['auth', 'route.permission'])
    ->prefix('admin/cms/kontak')
    ->name('admin.cms.kontak.')
    ->group(function (): void {
        Route::get('/', [KontakController::class, 'index'])->name('daftar');
        Route::put('/', [KontakController::class, 'perbarui'])->name('perbarui');
    });

Route::middleware(['auth', 'route.permission'])
    ->prefix('admin/cms/pesan-kontak')
    ->name('admin.cms.pesan-kontak.')
    ->group(function (): void {
        Route::get('/', [PesanKontakController::class, 'index'])->name('daftar');
        Route::patch('/{pesanKontak}/baca', [PesanKontakController::class, 'baca'])
            ->whereUuid('pesanKontak')
            ->name('baca');
    });
