<?php

use App\Http\Controllers\Admin\CatatanAktivitasController;
use App\Http\Controllers\Admin\DataIndukController;
use App\Http\Controllers\Admin\InterpretasiSkorController;
use App\Http\Controllers\Admin\PratinjauKomponenController;
use App\Http\Controllers\Admin\SertifikatController;
use App\Http\Controllers\DasborController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\OrientasiController;
use App\Http\Controllers\PratinjauController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ProgramTesPublikController;
use App\Http\Controllers\VerifikasiSertifikatController;
use App\Http\Controllers\WelcomeController;
use App\Http\Middleware\EnsureSessionIsCurrent;
use App\Http\Middleware\EnsureUserActive;
use App\Modules\Cms\Controllers\KontakPublikController;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->get('/media/{path}', [MediaController::class, 'serve'])
    ->where('path', '.*')
    ->name('media.serve');

Route::middleware('auth')->get('/media-privat/{path}', [MediaController::class, 'servePrivate'])
    ->where('path', '.*')
    ->name('media.privat');

Route::get('/', WelcomeController::class);

Route::get('/program-tes/{programTes}', ProgramTesPublikController::class)
    ->whereUuid('programTes')
    ->name('program-tes.detail');

Route::middleware('auth')->get('/preview/exam-take', [PratinjauController::class, 'pratinjauPengerjaan'])
    ->name('preview.exam-take');

Route::get('/verifikasi-sertifikat/scan', [VerifikasiSertifikatController::class, 'scan'])
    ->middleware('throttle:60,1')
    ->withoutMiddleware([
        AuthenticateSession::class,
        EnsureUserActive::class,
        EnsureSessionIsCurrent::class,
    ])
    ->name('sertifikat.scan');

Route::get('/verifikasi-sertifikat/{token}', [VerifikasiSertifikatController::class, 'show'])
    ->middleware('throttle:30,1')
    ->withoutMiddleware([
        AuthenticateSession::class,
        EnsureUserActive::class,
        EnsureSessionIsCurrent::class,
    ])
    ->name('sertifikat.verifikasi');

Route::post('/kontak', [KontakPublikController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('kontak.kirim');

Route::middleware(['auth', 'google.password', 'verified', 'role:peserta'])->prefix('onboarding')->name('onboarding.')->group(function () {
    Route::get('/verify-identity', [OrientasiController::class, 'verifikasiIdentitas'])->name('verify-identity');
    Route::post('/upload-identity', [OrientasiController::class, 'unggahIdentitas'])
        ->middleware('throttle:10,1')
        ->name('upload-identity');
});

Route::middleware(['auth', 'google.password', 'verified', 'verified.user'])->group(function () {
    Route::get('/dasbor', [DasborController::class, 'index'])->name('dasbor');

    Route::middleware('route.permission')->prefix('admin')->name('admin.')->group(function () {
        Route::middleware('route.permission')->group(function () {
            Route::get('/data-induk/program-tes', [DataIndukController::class, 'daftarProgramTes'])->name('data-induk.program-tes.daftar');
            Route::get('/data-induk/section', [DataIndukController::class, 'daftarSection'])->name('data-induk.section.daftar');
            Route::get('/data-induk/section/program-tes/{programTes}', [DataIndukController::class, 'daftarSectionPerProgramTes'])->name('data-induk.section.program-tes.daftar');
            Route::get('/data-induk/part-soal', [DataIndukController::class, 'daftarPartSoal'])->name('data-induk.part-soal.daftar');
            Route::get('/data-induk/fakultas', [DataIndukController::class, 'daftarFakultas'])->name('data-induk.fakultas.daftar');
            Route::get('/data-induk/program-studi', [DataIndukController::class, 'daftarProgramStudi'])->name('data-induk.program-studi.daftar');
            Route::get('/data-induk/program-studi/fakultas/{fakultas}', [DataIndukController::class, 'daftarProgramStudiPerFakultas'])->name('data-induk.program-studi.fakultas.daftar');
            Route::get('/data-induk/program-studi/fakultas/{fakultas}/tambah-massal', [DataIndukController::class, 'tambahProgramStudiMassal'])->name('data-induk.program-studi.fakultas.tambah-massal');
            Route::get('/data-induk/interpretasi-skor', [InterpretasiSkorController::class, 'index'])->name('data-induk.interpretasi-skor.daftar');
            Route::get('/data-induk/interpretasi-skor/program-tes/{programTes}', [InterpretasiSkorController::class, 'detailPerProgramTes'])->name('data-induk.interpretasi-skor.program-tes.daftar');
            Route::get('/data-induk/interpretasi-skor/program-tes/{programTes}/tambah-massal', [InterpretasiSkorController::class, 'tambahMassal'])->name('data-induk.interpretasi-skor.program-tes.tambah-massal');
        });

        Route::middleware('route.permission')->group(function () {
            Route::post('/data-induk/program-tes', [DataIndukController::class, 'simpanProgramTes'])->name('data-induk.program-tes.simpan');
            Route::put('/data-induk/program-tes/{programTes}', [DataIndukController::class, 'perbaruiProgramTes'])->name('data-induk.program-tes.perbarui');
            Route::delete('/data-induk/program-tes/{programTes}', [DataIndukController::class, 'hapusProgramTes'])->name('data-induk.program-tes.hapus');
            Route::post('/data-induk/section', [DataIndukController::class, 'simpanSection'])->name('data-induk.section.simpan');
            Route::post('/data-induk/section/urutkan', [DataIndukController::class, 'susunUlangSection'])->name('data-induk.section.urutkan');
            Route::put('/data-induk/section/{section}', [DataIndukController::class, 'perbaruiSection'])->name('data-induk.section.perbarui');
            Route::delete('/data-induk/section/{section}', [DataIndukController::class, 'hapusSection'])->name('data-induk.section.hapus');
            Route::post('/data-induk/part-soal', [DataIndukController::class, 'simpanPartSoal'])->name('data-induk.part-soal.simpan');
            Route::post('/data-induk/part-soal/urutkan', [DataIndukController::class, 'susunUlangPartSoal'])->name('data-induk.part-soal.urutkan');
            Route::put('/data-induk/part-soal/{partSoal}', [DataIndukController::class, 'perbaruiPartSoal'])->name('data-induk.part-soal.perbarui');
            Route::delete('/data-induk/part-soal/{partSoal}', [DataIndukController::class, 'hapusPartSoal'])->name('data-induk.part-soal.hapus');
            Route::post('/data-induk/fakultas', [DataIndukController::class, 'simpanFakultas'])->name('data-induk.fakultas.simpan');
            Route::put('/data-induk/fakultas/{fakultas}', [DataIndukController::class, 'perbaruiFakultas'])->name('data-induk.fakultas.perbarui');
            Route::delete('/data-induk/fakultas/{fakultas}', [DataIndukController::class, 'hapusFakultas'])->name('data-induk.fakultas.hapus');
            Route::post('/data-induk/program-studi', [DataIndukController::class, 'simpanProgramStudi'])->name('data-induk.program-studi.simpan');
            Route::post('/data-induk/program-studi/fakultas/{fakultas}/tambah-massal', [DataIndukController::class, 'simpanProgramStudiMassal'])->name('data-induk.program-studi.fakultas.simpan-massal');
            Route::put('/data-induk/program-studi/{programStudi}', [DataIndukController::class, 'perbaruiProgramStudi'])->name('data-induk.program-studi.perbarui');
            Route::delete('/data-induk/program-studi/{programStudi}', [DataIndukController::class, 'hapusProgramStudi'])->name('data-induk.program-studi.hapus');
            Route::post('/data-induk/interpretasi-skor', [InterpretasiSkorController::class, 'store'])->name('data-induk.interpretasi-skor.simpan');
            Route::post('/data-induk/interpretasi-skor/program-tes/{programTes}/tambah-massal', [InterpretasiSkorController::class, 'simpanMassal'])->name('data-induk.interpretasi-skor.program-tes.simpan-massal');
            Route::put('/data-induk/interpretasi-skor/{interpretasiSkor}', [InterpretasiSkorController::class, 'update'])->name('data-induk.interpretasi-skor.perbarui');
            Route::delete('/data-induk/interpretasi-skor/{interpretasiSkor}', [InterpretasiSkorController::class, 'destroy'])->name('data-induk.interpretasi-skor.hapus');
        });

        Route::middleware('route.permission')->get('/sertifikat', [SertifikatController::class, 'index'])->name('sertifikat.daftar');
        Route::middleware(['route.permission', 'throttle:60,1'])
            ->get('/sertifikat/scan/{token?}', [SertifikatController::class, 'scan'])
            ->where('token', '[A-Za-z0-9]{64}')
            ->name('sertifikat.scan');
        Route::middleware('route.permission')->get('/sertifikat/{sertifikat}/cetak', [SertifikatController::class, 'cetak'])->name('sertifikat.cetak');
        Route::middleware('route.permission')->post('/sertifikat', [SertifikatController::class, 'store'])->name('sertifikat.simpan');
        Route::middleware('route.permission')->post('/sertifikat/{sertifikat}/cabut', [SertifikatController::class, 'cabut'])->name('sertifikat.cabut');

        Route::middleware('route.permission')->get('/catatan-aktivitas', [CatatanAktivitasController::class, 'index'])->name('catatan-aktivitas.daftar');

        Route::middleware('route.permission')->get('/komponen', [PratinjauKomponenController::class, 'index'])->name('komponen.daftar');
    });

    Route::get('/profil', [ProfilController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfilController::class, 'update'])
        ->middleware('throttle:20,1')
        ->name('profile.update');
    Route::post('/profil/foto', [ProfilController::class, 'updatePhoto'])
        ->middleware('throttle:10,1')
        ->name('profile.photo.update');
    Route::post('/profil/ktm', [ProfilController::class, 'updateKtm'])
        ->middleware('throttle:10,1')
        ->name('profile.ktm.update');

    // Load module routes
    foreach (glob(app_path('Modules/*/routes.php')) as $moduleRoute) {
        require $moduleRoute;
    }
});

require __DIR__.'/auth.php';
