<?php

use App\Modules\Laporan\Controllers\LaporanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'route.permission'])
    ->prefix('admin/laporan')
    ->name('admin.laporan.')
    ->group(function () {
        Route::get('/sesi', [LaporanController::class, 'integritas'])->name('sesi');
        Route::get('/sesi/ekspor', [LaporanController::class, 'ekspor'])->name('sesi.ekspor');
        Route::get('/hasil', [LaporanController::class, 'hasil'])->name('hasil');
        Route::get('/hasil/ekspor', [LaporanController::class, 'eksporHasil'])->name('hasil.ekspor');
    });

Route::middleware(['auth', 'route.permission'])
    ->prefix('admin/laporan')
    ->name('admin.laporan.')
    ->group(function () {
        Route::get('/hasil/{sesiUjian}/preview', [LaporanController::class, 'previewHasil'])
            ->whereUuid('sesiUjian')
            ->name('hasil.preview');
    });
