<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OperatorAuthController;
use App\Http\Controllers\WargaAuthController;
use App\Http\Controllers\WargaUsulanController;
use App\Http\Controllers\CekStatusController;
use App\Http\Controllers\OperatorKelurahanController;
use Illuminate\Support\Facades\Route;

// ============ PUBLIC ============
Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->isWarga()
            ? redirect()->route('warga.beranda')
            : redirect()->route('operator.beranda');
    }
    return view('welcome-ayo');
})->name('beranda');

// ============ CEK STATUS (public, tanpa login) ============
Route::get('/cek-status', [CekStatusController::class, 'form'])->name('cek-status.form');
Route::post('/cek-status', [CekStatusController::class, 'cari'])
    ->middleware('throttle:10,1')
    ->name('cek-status.cari');

Route::get('/cek-status/{kode}', [CekStatusController::class, 'detail'])
    ->where('kode', '[A-Z0-9-]+')
    ->name('cek-status.detail');

Route::post('/cek-status/{kode}/tanya', [CekStatusController::class, 'tanya'])
    ->where('kode', '[A-Z0-9-]+')
    ->middleware('throttle:5,1')
    ->name('cek-status.tanya');

// ============ WARGA AUTH ============
Route::get('/masuk', [WargaAuthController::class, 'form'])->name('warga.masuk');
Route::post('/masuk/kirim-otp', [WargaAuthController::class, 'kirimOtp'])->name('warga.kirim-otp');
Route::get('/masuk/verifikasi', [WargaAuthController::class, 'formVerifikasi'])->name('warga.verifikasi');
Route::post('/masuk/verifikasi', [WargaAuthController::class, 'verifikasi'])->name('warga.verifikasi.submit');
Route::post('/masuk/kirim-ulang', [WargaAuthController::class, 'kirimUlang'])->name('warga.kirim-ulang');

// ============ OPERATOR AUTH ============
Route::get('/operator/masuk', [OperatorAuthController::class, 'form'])->name('operator.masuk');
Route::post('/operator/masuk', [OperatorAuthController::class, 'masuk'])->name('operator.masuk.submit');

// ============ LOGOUT ============
Route::post('/keluar', [WargaAuthController::class, 'keluar'])
    ->middleware('auth')->name('keluar');

// ============ WARGA ============
Route::middleware(['auth', 'role:WARGA'])->prefix('warga')->group(function () {
    Route::get('/beranda', [DashboardController::class, 'warga'])->name('warga.beranda');

    // Usulan — GET fallback (untuk refresh/back button)
    Route::get('/usulan/input', [WargaUsulanController::class, 'formInput'])->name('warga.usulan.input');

    Route::get('/usulan/rekomendasi', fn () => redirect()->route('warga.usulan.input')
        ->withErrors(['sesi' => 'Sesi rekomendasi berakhir. Silakan isi ulang.']));

    Route::get('/usulan/konfirmasi', fn () => redirect()->route('warga.usulan.input')
        ->withErrors(['sesi' => 'Sesi konfirmasi berakhir. Silakan isi ulang.']));

    Route::get('/usulan/simpan', fn () => redirect()->route('warga.usulan.input')
        ->withErrors(['sesi' => 'Sesi submit berakhir. Silakan isi ulang.']));

    // Usulan — POST actions
    Route::post('/usulan/rekomendasi', [WargaUsulanController::class, 'rekomendasi'])->name('warga.usulan.rekomendasi');
    Route::post('/usulan/konfirmasi', [WargaUsulanController::class, 'konfirmasi'])->name('warga.usulan.konfirmasi');
    Route::post('/usulan/simpan', [WargaUsulanController::class, 'simpan'])->name('warga.usulan.simpan');

    // Sukses
    Route::get('/usulan/sukses/{kode}', [WargaUsulanController::class, 'sukses'])->name('warga.usulan.sukses');
});

// ============ OPERATOR ============
Route::middleware(['auth', 'role:OP_KELURAHAN,OP_KECAMATAN,OP_SKPD,BAPPEDA,ADMIN'])
    ->prefix('operator')
    ->group(function () {
        Route::get('/beranda', function () {
            return auth()->user()->hasRole(\App\Enums\Role::OP_KELURAHAN)
                ? redirect()->route('operator.kelurahan.antrean')
                : redirect()->route('operator.beranda.umum');
        })->name('operator.beranda');

        Route::get('/beranda/umum', [\App\Http\Controllers\DashboardController::class, 'operator'])->name('operator.beranda.umum');

        // Dashboard khusus Operator Kelurahan
        Route::middleware('role:OP_KELURAHAN')->prefix('kelurahan')->group(function () {
            Route::get('/antrean', [\App\Http\Controllers\OperatorKelurahanController::class, 'antrean'])
                ->name('operator.kelurahan.antrean');
            Route::get('/semua', [\App\Http\Controllers\OperatorKelurahanController::class, 'semua'])
                ->name('operator.kelurahan.semua');
            Route::get('/konsep', [\App\Http\Controllers\OperatorKelurahanController::class, 'konsep'])
                ->name('operator.kelurahan.konsep');
            Route::get('/usulan/{id}', [\App\Http\Controllers\OperatorKelurahanController::class, 'detail'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.detail');
        });

        Route::post('/keluar', [OperatorAuthController::class, 'keluar'])->name('operator.keluar');
    });