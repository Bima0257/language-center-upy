<?php

use App\Modules\Notifikasi\Controllers\NotifikasiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])
    ->prefix('notifikasi')
    ->name('notifikasi.')
    ->group(function (): void {
        Route::get('/', [NotifikasiController::class, 'index'])->name('daftar');
        Route::get('/ringkasan', [NotifikasiController::class, 'ringkasan'])
            ->middleware('throttle:120,1')
            ->name('ringkasan');
        Route::patch('/semua/baca', [NotifikasiController::class, 'bacaSemua'])->name('semua.baca');
        Route::patch('/{notifikasi}/baca', [NotifikasiController::class, 'baca'])
            ->whereUuid('notifikasi')
            ->name('baca');
    });
