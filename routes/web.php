<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OperatorAuthController;
use App\Http\Controllers\WargaAuthController;
use App\Http\Controllers\WargaUsulanController;
use App\Http\Controllers\CekStatusController;
use App\Http\Controllers\OperatorKelurahanController;
use App\Http\Controllers\OperatorKecamatanController;
use App\Http\Controllers\OperatorSkpdController;
use App\Http\Controllers\BappedaController;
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
// Pendaftaran Warga
Route::get('/daftar', [WargaAuthController::class, 'formDaftar'])->name('warga.daftar');
Route::post('/daftar', [WargaAuthController::class, 'prosesDaftar'])->name('warga.daftar.submit');

// API untuk Dropdown Kelurahan Dinamis
Route::get('/api/wilayah/kelurahan/{id_kecamatan}', function($id_kecamatan) {
    return response()->json(
        \App\Models\Wilayah::where('level', 'KELURAHAN')
            ->where('id_induk', $id_kecamatan)
            ->where('aktif', true) // <-- Tambahkan ini
            ->get(['id', 'nama'])
    );
});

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

    Route::post('/usulan/api-rekomendasi', [WargaUsulanController::class, 'apiRekomendasi'])
        ->name('warga.usulan.api-rekomendasi');
});

// ============ OPERATOR ============
Route::middleware(['auth', 'role:OP_KELURAHAN,OP_KECAMATAN,OP_SKPD,BAPPEDA,ADMIN'])
    ->prefix('operator')
    ->group(function () {
        Route::get('/beranda', function () {
            $user = auth()->user();
        
            return match (true) {
                $user->hasRole(\App\Enums\Role::OP_KELURAHAN) => redirect()->route('operator.kelurahan.antrean'),
                $user->hasRole(\App\Enums\Role::OP_KECAMATAN) => redirect()->route('operator.kecamatan.antrean'),
                $user->hasRole(\App\Enums\Role::OP_SKPD) => redirect()->route('operator.skpd.antrean'),
                $user->hasRole(\App\Enums\Role::BAPPEDA) => redirect()->route('operator.bappeda.konsep'),
                default => redirect()->route('operator.beranda.umum'),
            };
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
            Route::post('/usulan/{id}/putuskan', [OperatorKelurahanController::class, 'putuskan'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.putuskan');
            Route::post('/usulan/{id}/tolak', [OperatorKelurahanController::class, 'tolak'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.tolak');
            Route::post('/konsep/simpan', [\App\Http\Controllers\OperatorKelurahanController::class, 'simpanKonsep'])
                ->name('operator.kelurahan.konsep.simpan');
            Route::post('/konsep/permintaan/{id}/tanggapi', [\App\Http\Controllers\OperatorKelurahanController::class, 'tanggapiPermintaan'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.konsep.tanggapi');
            Route::post('/konsep/kampung', [\App\Http\Controllers\OperatorKelurahanController::class, 'simpanKampung'])
                ->name('operator.kelurahan.konsep.kampung.simpan');
            Route::post('/konsep/kampung/{id}/hapus', [\App\Http\Controllers\OperatorKelurahanController::class, 'hapusKampung'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.konsep.kampung.hapus');       
        });

        // Dashboard Operator Kecamatan
        Route::middleware('role:OP_KECAMATAN')->prefix('kecamatan')->group(function () {
            Route::get('/antrean', [OperatorKecamatanController::class, 'antrean'])
                ->name('operator.kecamatan.antrean');
            Route::get('/semua', [OperatorKecamatanController::class, 'semua'])
                ->name('operator.kecamatan.semua');
            Route::get('/usulan/{id}', [OperatorKecamatanController::class, 'detail'])
                ->where('id', '[0-9]+')
                ->name('operator.kecamatan.detail');
            Route::post('/usulan/{id}/putuskan', [OperatorKecamatanController::class, 'putuskan'])
                ->where('id', '[0-9]+')
                ->name('operator.kecamatan.putuskan');
            Route::post('/usulan/{id}/tolak', [OperatorKecamatanController::class, 'tolak'])
                ->where('id', '[0-9]+')
                ->name('operator.kecamatan.tolak');
            Route::post('/usulan/{id}/tarik', [OperatorKecamatanController::class, 'tarik'])
                ->where('id', '[0-9]+')
                ->name('operator.kecamatan.tarik');
                Route::get('/konsep', [\App\Http\Controllers\OperatorKecamatanController::class, 'konsep'])
                ->name('operator.kecamatan.konsep');
            Route::get('/konsep/{id}', [\App\Http\Controllers\OperatorKecamatanController::class, 'konsepDetail'])
                ->where('id', '[0-9]+')
                ->name('operator.kecamatan.konsep.detail');
            Route::post('/konsep/{id}/minta-perbaikan', [\App\Http\Controllers\OperatorKecamatanController::class, 'mintaPerbaikan'])
                ->where('id', '[0-9]+')
                ->name('operator.kecamatan.konsep.minta');
            Route::post('/konsep/{id}/verifikasi', [OperatorKecamatanController::class, 'verifikasiKonsep'])
                ->where('id', '[0-9]+')
                ->name('operator.kecamatan.konsep.verifikasi-konsep');
            Route::post('/konsep/permintaan/{id}/verifikasi', [OperatorKecamatanController::class, 'verifikasiPermintaan'])
                ->where('id', '[0-9]+')
                ->name('operator.kecamatan.konsep.verifikasi');
        });

        // Dashboard SKPD
        Route::middleware('role:OP_SKPD,ADMIN')->prefix('skpd')->group(function () {
            Route::get('/antrean', [OperatorSkpdController::class, 'antrean'])
                ->name('operator.skpd.antrean');
            Route::get('/semua', [OperatorSkpdController::class, 'semua'])
                ->name('operator.skpd.semua');
            Route::get('/penerusan/{id}', [OperatorSkpdController::class, 'detail'])
                ->where('id', '[0-9]+')
                ->name('operator.skpd.detail');
            Route::post('/penerusan/{id}/tanggapi-tindak-lanjut', [OperatorSkpdController::class, 'tanggapiTindakLanjut'])
                ->where('id', '[0-9]+')
                ->name('operator.skpd.tanggapi-tindak-lanjut');
            Route::post('/penerusan/{id}/tanggapi-tanpa-tindak', [OperatorSkpdController::class, 'tanggapiTanpaTindak'])
                ->where('id', '[0-9]+')
                ->name('operator.skpd.tanggapi-tanpa-tindak');
            Route::post('/penerusan/{id}/tolak', [OperatorSkpdController::class, 'tolak'])
                ->where('id', '[0-9]+')
                ->name('operator.skpd.tolak');
            Route::post('/penerusan/{id}/kembalikan', [OperatorSkpdController::class, 'kembalikan'])
                ->where('id', '[0-9]+')
                ->name('operator.skpd.kembalikan');
            Route::post('/penerusan/{id}/ajukan-perpanjangan', [OperatorSkpdController::class, 'ajukanPerpanjangan'])
                ->where('id', '[0-9]+')
                ->name('operator.skpd.ajukan-perpanjangan');
            Route::post('/penerusan/{id}/unggah-bukti-perbaikan', [OperatorSkpdController::class, 'unggahBuktiPerbaikan'])
                ->where('id', '[0-9]+')
                ->name('operator.skpd.unggah-bukti-perbaikan');
        });

        // Dashboard Bappeda
        Route::middleware('role:BAPPEDA,ADMIN')->prefix('bappeda')->group(function () {
            Route::get('/konsep', [BappedaController::class, 'konsep'])
                ->name('operator.bappeda.konsep');
            Route::get('/konsep/{id}', [BappedaController::class, 'konsepDetail'])
                ->where('id', '[0-9]+')
                ->name('operator.bappeda.konsep.detail');
            Route::post('/konsep/{id}/verifikasi-final', [BappedaController::class, 'verifikasiFinal'])
                ->where('id', '[0-9]+')
                ->name('operator.bappeda.konsep.verifikasi-final');
            Route::post('/konsep/{id}/minta-perbaikan', [BappedaController::class, 'mintaPerbaikan'])
                ->where('id', '[0-9]+')
                ->name('operator.bappeda.konsep.minta-perbaikan');
            Route::get('/verifikasi-bukti', [BappedaController::class, 'verifikasiBukti'])
                ->name('operator.bappeda.verifikasi-bukti');
            Route::post('/verifikasi-bukti/{id}', [BappedaController::class, 'prosesVerifikasiBukti'])
                ->where('id', '[0-9]+')
                ->name('operator.bappeda.verifikasi-bukti.proses');
            Route::get('/verifikasi-penolakan', [BappedaController::class, 'verifikasiPenolakan'])
                ->name('operator.bappeda.verifikasi-penolakan');
            Route::post('/verifikasi-penolakan/{id}', [BappedaController::class, 'prosesVerifikasiPenolakan'])
                ->where('id', '[0-9]+')
                ->name('operator.bappeda.verifikasi-penolakan.proses');
            Route::get('/verifikasi-perpanjangan', [BappedaController::class, 'verifikasiPerpanjangan'])
                ->name('operator.bappeda.verifikasi-perpanjangan');
            Route::post('/verifikasi-perpanjangan/{id}', [BappedaController::class, 'prosesVerifikasiPerpanjangan'])
                ->where('id', '[0-9]+')
                ->name('operator.bappeda.verifikasi-perpanjangan.proses');
            Route::get('/rekap-kota', [BappedaController::class, 'rekapKota'])
                ->name('operator.bappeda.rekap-kota');
            Route::post('/rekap-kota/{id}/layak', [BappedaController::class, 'tandaiLayakRekap'])
                ->where('id', '[0-9]+')
                ->name('operator.bappeda.rekap-kota.layak');
            Route::post('/rekap-kota/{id}/batal-layak', [BappedaController::class, 'batalkanLayakRekap'])
                ->where('id', '[0-9]+')
                ->name('operator.bappeda.rekap-kota.batal-layak');
            Route::get('/setting', [BappedaController::class, 'settingSiklus'])
                ->name('operator.bappeda.setting');
            Route::post('/setting', [BappedaController::class, 'updateSettingSiklus'])
                ->name('operator.bappeda.setting.update');
        });

        // Dashboard Admin Pemerintah Daerah
        Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
            
            // Routes Manajemen Wilayah
            Route::prefix('wilayah')->name('wilayah.')->group(function () {
                Route::get('/', [\App\Http\Controllers\AdminWilayahController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\AdminWilayahController::class, 'store'])->name('store');
                Route::post('/import', [\App\Http\Controllers\AdminWilayahController::class, 'import'])->name('import');
                Route::get('/export', [\App\Http\Controllers\AdminWilayahController::class, 'export'])->name('export'); // <-- Sudah benar
                Route::get('/{id}/edit', [\App\Http\Controllers\AdminWilayahController::class, 'edit'])->name('edit');
                Route::put('/{id}', [\App\Http\Controllers\AdminWilayahController::class, 'update'])->name('update');
                Route::delete('/{id}', [\App\Http\Controllers\AdminWilayahController::class, 'destroy'])->name('destroy');
                Route::patch('/{id}/toggle', [\App\Http\Controllers\AdminWilayahController::class, 'toggleAktif'])->name('toggle');
            });

            // Routes Manajemen SKPD
            Route::prefix('skpd')->name('skpd.')->group(function () {
                Route::get('/', [\App\Http\Controllers\AdminSkpdController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\AdminSkpdController::class, 'store'])->name('store');
                Route::post('/import', [\App\Http\Controllers\AdminSkpdController::class, 'import'])->name('import');
                Route::get('/export', [\App\Http\Controllers\AdminSkpdController::class, 'export'])->name('export');
                Route::get('/{id}/edit', [\App\Http\Controllers\AdminSkpdController::class, 'edit'])->name('edit');
                Route::put('/{id}', [\App\Http\Controllers\AdminSkpdController::class, 'update'])->name('update');
                Route::delete('/{id}', [\App\Http\Controllers\AdminSkpdController::class, 'destroy'])->name('destroy');
                Route::patch('/{id}/toggle', [\App\Http\Controllers\AdminSkpdController::class, 'toggleAktif'])->name('toggle');
            });

        });

        Route::post('/keluar', [OperatorAuthController::class, 'keluar'])->name('operator.keluar');

        // Notifikasi (shared untuk semua operator role)
        Route::get('/notifikasi', [\App\Http\Controllers\NotifikasiController::class, 'list'])
            ->name('operator.notifikasi.list');
        Route::post('/notifikasi/{id}/read', [\App\Http\Controllers\NotifikasiController::class, 'markRead'])
            ->where('id', '[0-9]+')
            ->name('operator.notifikasi.read');
        Route::post('/notifikasi/mark-all-read', [\App\Http\Controllers\NotifikasiController::class, 'markAllRead'])
            ->name('operator.notifikasi.mark-all-read');
    });