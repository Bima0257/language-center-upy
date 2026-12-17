<?php

use App\Modules\PelaksanaanUjian\Controllers\NilaiOfflineController;
use App\Modules\PelaksanaanUjian\Controllers\SesiUjianController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'route.permission'])
    ->prefix('ujian')
    ->name('ujian.')
    ->group(function () {
        Route::get('/tersedia', [SesiUjianController::class, 'tersedia'])->name('tersedia');
        Route::get('/riwayat', [SesiUjianController::class, 'riwayat'])->name('riwayat');
        Route::get('/sesi/{sesiUjian}/hasil', [SesiUjianController::class, 'hasil'])
            ->whereUuid('sesiUjian')
            ->name('hasil');
        Route::get('/jadwal', [SesiUjianController::class, 'jadwal'])->name('jadwal');
        Route::get('/sertifikat', [SesiUjianController::class, 'sertifikat'])->name('sertifikat');
        Route::get('/sertifikat/{sertifikat}', [SesiUjianController::class, 'detailSertifikat'])
            ->whereUuid('sertifikat')
            ->name('sertifikat.detail');
        Route::get('/tryout/{ujian}/aset', [SesiUjianController::class, 'asetTryout'])
            ->whereUuid('ujian')
            ->name('tryout.aset');
        Route::post('/tryout/{ujian}/mulai', [SesiUjianController::class, 'mulaiTryout'])->name('tryout.mulai');
        Route::get('/slot/{slotUjian}/pemeriksaan-awal', [SesiUjianController::class, 'pemeriksaanAwal'])->name('pemeriksaan-awal');
        Route::post('/slot/{slotUjian}/mulai', [SesiUjianController::class, 'mulai'])
            ->middleware('throttle:10,1')
            ->name('mulai');

        Route::middleware(['exam.session.active', 'exam.desktop'])->group(function () {
            Route::get('/sesi/{sesiUjian}/{partUjian?}', [SesiUjianController::class, 'kerjakan'])->name('kerjakan');
            Route::post('/sesi/{sesiUjian}/jawaban', [SesiUjianController::class, 'simpanJawaban'])->name('simpan-jawaban');
            Route::post('/sesi/{sesiUjian}/selesaikan-part', [SesiUjianController::class, 'selesaikanPart'])->name('selesaikan-part');
            Route::post('/sesi/{sesiUjian}/selesaikan-section', [SesiUjianController::class, 'selesaikanSection'])->name('selesaikan-section');
            Route::post('/sesi/{sesiUjian}/serahkan', [SesiUjianController::class, 'serahkan'])->name('serahkan');
            Route::post('/sesi/{sesiUjian}/keluar', [SesiUjianController::class, 'keluarTryout'])->name('keluar-tryout');
            Route::post('/sesi/{sesiUjian}/keaktifan', [SesiUjianController::class, 'keaktifan'])->name('keaktifan');
            Route::post('/sesi/{sesiUjian}/catat-pelanggaran', [SesiUjianController::class, 'catatPelanggaran'])->name('catat-pelanggaran');
            Route::post('/sesi/{sesiUjian}/audio/{materiSoal}/putar', [SesiUjianController::class, 'putarAudio'])->name('putar-audio');
        });
    });

Route::middleware(['auth', 'route.permission'])
    ->prefix('admin/nilai-offline')
    ->name('admin.nilai-offline.')
    ->group(function () {
        Route::get('/', [NilaiOfflineController::class, 'index'])->name('daftar');
        Route::get('/massal', [NilaiOfflineController::class, 'massal'])->name('massal');
        Route::post('/massal', [NilaiOfflineController::class, 'simpanMassal'])->name('simpan-massal');
        Route::post('/{pendaftaranUjian}', [NilaiOfflineController::class, 'simpan'])
            ->whereUuid('pendaftaranUjian')
            ->name('simpan');
    });
