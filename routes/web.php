<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OperatorAuthController;
use App\Http\Controllers\WargaAuthController;
use App\Http\Controllers\WargaUsulanController;
use App\Http\Controllers\CekStatusController;
use App\Http\Controllers\OperatorKelurahanController;
use App\Http\Controllers\OperatorKecamatanController;
use App\Http\Controllers\OperatorSkpdController;
use App\Http\Controllers\BappedaController;
use App\Http\Controllers\AdminWilayahController;
use App\Http\Controllers\AdminSkpdController;
use App\Http\Controllers\AdminKamusController;
use App\Http\Controllers\AdminRoleController;
use App\Http\Controllers\AdminTenantController;
use App\Http\Controllers\NotifikasiController;

/*
|--------------------------------------------------------------------------
| 1. PUBLIC ROUTES (Bisa diakses tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    // Jika ada error tenant, JANGAN redirect ke dashboard meskipun sudah login
    $hasError = request()->query('err') === 'tenant';

    if (auth()->check() && !$hasError) {
        return auth()->user()->isWarga()
            ? redirect()->route('warga.beranda')
            : redirect()->route('operator.beranda');
    }

    if (app()->bound('tenant')) {
        $tenant = app('tenant');
        return view('tenant-welcome', compact('tenant'));
    }

    return view('welcome-ayo');
})->name('beranda');

// Cek Status Usulan
Route::get('/cek-status', [CekStatusController::class, 'form'])->name('cek-status.form');
Route::post('/cek-status', [CekStatusController::class, 'cari'])->middleware('throttle:10,1')->name('cek-status.cari');
Route::get('/cek-status/{kode}', [CekStatusController::class, 'detail'])->where('kode', '[A-Za-z0-9\-]+')->name('cek-status.detail');
Route::post('/cek-status/{kode}/tanya', [CekStatusController::class, 'tanya'])->where('kode', '[A-Za-z0-9\-]+')->middleware('throttle:5,1')->name('cek-status.tanya');

// ============ PROFIL (Semua Role) ============
Route::middleware(['auth', \App\Http\Middleware\RequireTenant::class])->prefix('profil')->name('profil.')->group(function () {
    Route::get('/', [\App\Http\Controllers\ProfileController::class, 'index'])->name('index');
    Route::put('/', [\App\Http\Controllers\ProfileController::class, 'updateProfile'])->name('update');
    Route::put('/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('password');
});

// Logout (Shared)
Route::post('/keluar', [WargaAuthController::class, 'keluar'])->middleware('auth')->name('keluar');

/*
|--------------------------------------------------------------------------
| 2. AUTH ROUTES (Membutuhkan Subdomain Tenant)
|--------------------------------------------------------------------------
*/
Route::middleware([\App\Http\Middleware\RequireTenant::class])->group(function () {
    
    // Warga Auth
    Route::get('/masuk', [WargaAuthController::class, 'form'])->name('warga.masuk');
    Route::post('/masuk/kirim-otp', [WargaAuthController::class, 'kirimOtp'])->name('warga.kirim-otp');
    Route::get('/masuk/verifikasi', [WargaAuthController::class, 'formVerifikasi'])->name('warga.verifikasi');
    Route::post('/masuk/verifikasi', [WargaAuthController::class, 'verifikasi'])->name('warga.verifikasi.submit');
    Route::post('/masuk/kirim-ulang', [WargaAuthController::class, 'kirimUlang'])->name('warga.kirim-ulang');
    Route::get('/daftar', [WargaAuthController::class, 'formDaftar'])->name('warga.daftar');
    Route::post('/daftar', [WargaAuthController::class, 'prosesDaftar'])->name('warga.daftar.submit');

    // Operator Auth
    Route::get('/operator/masuk', [OperatorAuthController::class, 'form'])->name('operator.masuk');
    Route::post('/operator/masuk', [OperatorAuthController::class, 'masuk'])->name('operator.masuk.submit');
    
});

/*
|--------------------------------------------------------------------------
| 3. WARGA ROUTES (Butuh Login sebagai WARGA)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:WARGA', \App\Http\Middleware\RequireTenant::class])->prefix('warga')->group(function () {
    Route::get('/beranda', [DashboardController::class, 'warga'])->name('warga.beranda');
    // --- RUTE USULAN WARGA ---
    // 1. Tampilkan Form Input
    Route::get('/usulan/input', [WargaUsulanController::class, 'formInput'])->name('warga.usulan.input');
    // 2. Tampilkan Form Konfirmasi (GET)
    Route::get('/usulan/konfirmasi', [WargaUsulanController::class, 'konfirmasi'])->name('warga.usulan.konfirmasi');
    // 3. Aksi Kirim Data Rekomendasi (POST)
    Route::post('/usulan/rekomendasi', [WargaUsulanController::class, 'rekomendasi'])->name('warga.usulan.rekomendasi');
    // 4. Aksi Simpan Final (POST)
    Route::post('/usulan/simpan', [WargaUsulanController::class, 'simpan'])->name('warga.usulan.simpan');
    // 5. Halaman Sukses
    Route::get('/usulan/sukses/{kode}', [WargaUsulanController::class, 'sukses'])->name('warga.usulan.sukses');
    // 6. API AI
    Route::post('/usulan/api-rekomendasi', [WargaUsulanController::class, 'apiRekomendasi'])->name('warga.usulan.api-rekomendasi');
    // 7. Fallback jika user me-refresh halaman simpan
    Route::get('/usulan/simpan', fn () => redirect()->route('warga.usulan.input')->withErrors(['sesi' => 'Sesi submit berakhir. Silakan isi ulang.']));
});

/*
|--------------------------------------------------------------------------
| 4. OPERATOR ROUTES (Butuh Login sebagai Operator/SKPD/Bappeda/Admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:OP_KELURAHAN,OP_KECAMATAN,OP_SKPD,BAPPEDA,ADMIN', \App\Http\Middleware\RequireTenant::class])
    ->prefix('operator')
    ->group(function () {
        
        // Redirect Beranda berdasarkan Role
        Route::get('/beranda', function () {
            $user = auth()->user();
            return match (true) {
                $user->hasRole(\App\Enums\Role::OP_KELURAHAN) => redirect()->route('operator.kelurahan.antrean'),
                $user->hasRole(\App\Enums\Role::OP_KECAMATAN) => redirect()->route('operator.kecamatan.antrean'),
                $user->hasRole(\App\Enums\Role::OP_SKPD) => redirect()->route('operator.skpd.antrean'),
                $user->hasRole(\App\Enums\Role::BAPPEDA) => redirect()->route('operator.bappeda.konsep'),
                $user->hasRole(\App\Enums\Role::ADMIN) => redirect()->route('admin.tenant.index'),
                default => redirect()->route('operator.beranda.umum'),
            };
        })->name('operator.beranda');
        
        Route::get('/beranda/umum', [DashboardController::class, 'operator'])->name('operator.beranda.umum');

        Route::middleware(['auth'])->prefix('profil')->name('profil.')->group(function () {
            Route::get('/', [\App\Http\Controllers\ProfileController::class, 'index'])->name('index');
            Route::put('/', [\App\Http\Controllers\ProfileController::class, 'updateProfile'])->name('update');
            Route::put('/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('password');
        });

        // --- Operator Kelurahan ---
        Route::middleware('role:OP_KELURAHAN')->prefix('kelurahan')->group(function () {

            // === Antrean & Semua Usulan ===
            Route::get('/antrean', [OperatorKelurahanController::class, 'antrean'])->name('operator.kelurahan.antrean');
            Route::get('/semua',   [OperatorKelurahanController::class, 'semua'])->name('operator.kelurahan.semua');

            // === Konsep (Form 1) ===
            // Index — daftar konsep per tahun
            Route::get('/konsep',
                [OperatorKelurahanController::class, 'konsep'])
                ->name('operator.kelurahan.konsep');

            // Form — tampilkan/edit konsep tahun tertentu (readonly jika arsip / periode tutup)
            Route::get('/konsep/form/{tahun}',
                [OperatorKelurahanController::class, 'konsepForm'])
                ->where('tahun', '[0-9]{4}')
                ->name('operator.kelurahan.konsep.form');

            // Simpan tema utama
            Route::post('/konsep/simpan',
                [OperatorKelurahanController::class, 'simpanKonsep'])
                ->name('operator.kelurahan.konsep.simpan');

            // Tanggapi permintaan perbaikan (dari Kemantren / Bappeda)
            Route::post('/konsep/permintaan/{id}/tanggapi',
                [OperatorKelurahanController::class, 'tanggapiPermintaan'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.konsep.tanggapi');

            // CRUD Kampung
            Route::post('/konsep/kampung',
                [OperatorKelurahanController::class, 'simpanKampung'])
                ->name('operator.kelurahan.konsep.kampung.simpan');

            Route::post('/konsep/kampung/{id}/hapus',
                [OperatorKelurahanController::class, 'hapusKampung'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.konsep.kampung.hapus');

            // Ajukan ke Kemantren
            Route::post('/konsep/{id}/ajukan',
                [OperatorKelurahanController::class, 'ajukanKonsep'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.konsep.ajukan');

            // === Usulan ===
            Route::get('/usulan/{id}',
                [OperatorKelurahanController::class, 'detail'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.detail');

            Route::post('/usulan/{id}/putuskan',
                [OperatorKelurahanController::class, 'putuskan'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.putuskan');

            Route::post('/usulan/{id}/tolak',
                [OperatorKelurahanController::class, 'tolak'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.tolak');

            // === Cetak PDF ===
            Route::get('/usulan/cetak-form1',
                [OperatorKelurahanController::class, 'cetakForm1'])
                ->name('operator.kelurahan.cetak-form1');

            Route::get('/usulan/cetak-form2',
                [OperatorKelurahanController::class, 'cetakForm2'])
                ->name('operator.kelurahan.cetak-form2');

            // === Manajemen User Kelurahan ===
            Route::get('/user',    [\App\Http\Controllers\OperatorUserController::class, 'index'])->name('operator.kelurahan.user.index');
            Route::post('/user',   [\App\Http\Controllers\OperatorUserController::class, 'store'])->name('operator.kelurahan.user.store');
            Route::delete('/user/{id}', [\App\Http\Controllers\OperatorUserController::class, 'destroy'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.user.destroy');
            Route::patch('/user/{id}/toggle', [\App\Http\Controllers\OperatorUserController::class, 'toggleAktif'])
                ->where('id', '[0-9]+')
                ->name('operator.kelurahan.user.toggle');

            // === Statistik ===
            Route::get('/statistik',
                [OperatorKelurahanController::class, 'statistik'])
                ->name('operator.kelurahan.statistik');
        });

        // --- Operator Kecamatan ---
        Route::middleware('role:OP_KECAMATAN')->prefix('kecamatan')->group(function () {
            Route::get('/antrean', [OperatorKecamatanController::class, 'antrean'])->name('operator.kecamatan.antrean');
            Route::get('/semua', [OperatorKecamatanController::class, 'semua'])->name('operator.kecamatan.semua');
            Route::get('/usulan/{id}', [OperatorKecamatanController::class, 'detail'])->where('id', '[0-9]+')->name('operator.kecamatan.detail');
            Route::post('/usulan/{id}/putuskan', [OperatorKecamatanController::class, 'putuskan'])->where('id', '[0-9]+')->name('operator.kecamatan.putuskan');
            Route::post('/usulan/{id}/tolak', [OperatorKecamatanController::class, 'tolak'])->where('id', '[0-9]+')->name('operator.kecamatan.tolak');
            Route::post('/usulan/{id}/tarik', [OperatorKecamatanController::class, 'tarik'])->where('id', '[0-9]+')->name('operator.kecamatan.tarik');
            Route::post('/usulan/{id}/kembalikan-kelurahan', [OperatorKecamatanController::class, 'kembalikanKeKelurahan'])
                ->where('id', '[0-9]+')
                ->name('operator.kecamatan.kembalikan-kelurahan');
            Route::get('/konsep', [OperatorKecamatanController::class, 'konsep'])->name('operator.kecamatan.konsep');
            Route::get('/konsep/{id}', [OperatorKecamatanController::class, 'konsepDetail'])->where('id', '[0-9]+')->name('operator.kecamatan.konsep.detail');
            Route::post('/konsep/{id}/minta-perbaikan', [OperatorKecamatanController::class, 'mintaPerbaikan'])->where('id', '[0-9]+')->name('operator.kecamatan.konsep.minta');
            Route::post('/konsep/{id}/verifikasi', [OperatorKecamatanController::class, 'verifikasiKonsep'])->where('id', '[0-9]+')->name('operator.kecamatan.konsep.verifikasi-konsep');
            Route::post('/konsep/permintaan/{id}/verifikasi', [OperatorKecamatanController::class, 'verifikasiPermintaan'])->where('id', '[0-9]+')->name('operator.kecamatan.konsep.verifikasi');
            Route::get('/user', [\App\Http\Controllers\OperatorUserController::class, 'index'])->name('operator.kecamatan.user.index');
            Route::post('/user', [\App\Http\Controllers\OperatorUserController::class, 'store'])->name('operator.kecamatan.user.store');
            Route::delete('/user/{id}', [\App\Http\Controllers\OperatorUserController::class, 'destroy'])->name('operator.kecamatan.user.destroy');
            Route::patch('/user/{id}/toggle', [\App\Http\Controllers\OperatorUserController::class, 'toggleAktif'])->name('operator.kecamatan.user.toggle');
            Route::get('/statistik', [OperatorKecamatanController::class, 'statistik'])->name('operator.kecamatan.statistik');
            Route::get('/cetak-form3', [OperatorKecamatanController::class, 'cetakForm3'])->name('operator.kecamatan.cetak-form3');
        });

        // --- Operator SKPD ---
        Route::middleware('role:OP_SKPD,ADMIN')->prefix('skpd')->group(function () {
            Route::get('/antrean', [OperatorSkpdController::class, 'antrean'])->name('operator.skpd.antrean');
            Route::get('/semua', [OperatorSkpdController::class, 'semua'])->name('operator.skpd.semua');
            Route::get('/penerusan/{id}', [OperatorSkpdController::class, 'detail'])->where('id', '[0-9]+')->name('operator.skpd.detail');
            Route::post('/penerusan/{id}/tanggapi-tindak-lanjut', [OperatorSkpdController::class, 'tanggapiTindakLanjut'])->where('id', '[0-9]+')->name('operator.skpd.tanggapi-tindak-lanjut');
            Route::post('/penerusan/{id}/tanggapi-tanpa-tindak', [OperatorSkpdController::class, 'tanggapiTanpaTindak'])->where('id', '[0-9]+')->name('operator.skpd.tanggapi-tanpa-tindak');
            Route::post('/penerusan/{id}/tolak', [OperatorSkpdController::class, 'tolak'])->where('id', '[0-9]+')->name('operator.skpd.tolak');
            Route::post('/penerusan/{id}/kembalikan', [OperatorSkpdController::class, 'kembalikan'])->where('id', '[0-9]+')->name('operator.skpd.kembalikan');
            Route::post('/penerusan/{id}/ajukan-perpanjangan', [OperatorSkpdController::class, 'ajukanPerpanjangan'])->where('id', '[0-9]+')->name('operator.skpd.ajukan-perpanjangan');
            Route::post('/penerusan/{id}/unggah-bukti-perbaikan', [OperatorSkpdController::class, 'unggahBuktiPerbaikan'])->where('id', '[0-9]+')->name('operator.skpd.unggah-bukti-perbaikan');
            Route::get('/statistik', [OperatorSkpdController::class, 'statistik'])->name('operator.skpd.statistik');
        });

        // --- Bappeda ---
        Route::middleware('role:BAPPEDA,ADMIN')->prefix('bappeda')->group(function () {
            // Operasional Bappeda
            Route::get('/konsep', [BappedaController::class, 'konsep'])->name('operator.bappeda.konsep');
            Route::get('/konsep/{id}', [BappedaController::class, 'konsepDetail'])->where('id', '[0-9]+')->name('operator.bappeda.konsep.detail');
            Route::post('/konsep/{id}/verifikasi-final', [BappedaController::class, 'verifikasiFinal'])->where('id', '[0-9]+')->name('operator.bappeda.konsep.verifikasi-final');
            Route::post('/konsep/{id}/minta-perbaikan', [BappedaController::class, 'mintaPerbaikan'])->where('id', '[0-9]+')->name('operator.bappeda.konsep.minta-perbaikan');
            Route::get('/verifikasi-bukti', [BappedaController::class, 'verifikasiBukti'])->name('operator.bappeda.verifikasi-bukti');
            Route::post('/verifikasi-bukti/{id}', [BappedaController::class, 'prosesVerifikasiBukti'])->where('id', '[0-9]+')->name('operator.bappeda.verifikasi-bukti.proses');
            Route::get('/verifikasi-penolakan', [BappedaController::class, 'verifikasiPenolakan'])->name('operator.bappeda.verifikasi-penolakan');
            Route::post('/verifikasi-penolakan/{id}', [BappedaController::class, 'prosesVerifikasiPenolakan'])->where('id', '[0-9]+')->name('operator.bappeda.verifikasi-penolakan.proses');
            Route::get('/verifikasi-perpanjangan', [BappedaController::class, 'verifikasiPerpanjangan'])->name('operator.bappeda.verifikasi-perpanjangan');
            Route::post('/verifikasi-perpanjangan/{id}', [BappedaController::class, 'prosesVerifikasiPerpanjangan'])->where('id', '[0-9]+')->name('operator.bappeda.verifikasi-perpanjangan.proses');
            Route::get('/rekap-kota', [BappedaController::class, 'rekapKota'])->name('operator.bappeda.rekap-kota');
            Route::post('/rekap-kota/{id}/layak', [BappedaController::class, 'tandaiLayakRekap'])->where('id', '[0-9]+')->name('operator.bappeda.rekap-kota.layak');
            Route::post('/rekap-kota/{id}/batal-layak', [BappedaController::class, 'batalkanLayakRekap'])->where('id', '[0-9]+')->name('operator.bappeda.rekap-kota.batal-layak');
            Route::get('/setting', [BappedaController::class, 'settingSiklus'])->name('operator.bappeda.setting');
            Route::post('/setting', [BappedaController::class, 'updateSettingSiklus'])->name('operator.bappeda.setting.update');
            Route::get('/statistik', [BappedaController::class, 'statistik'])->name('operator.bappeda.statistik');
            // Timeline item (di grup kamus yang sudah ada)
            Route::get('/kamus-tahun/item/{id}/timeline', [\App\Http\Controllers\KamusTahunController::class, 'timeline'])
                ->whereNumber('id')
                ->name('operator.bappeda.kamus-tahun.timeline');

            // Master Data Bappeda
            Route::prefix('master/wilayah')->name('operator.bappeda.wilayah.')->group(function () {
                Route::get('/', [AdminWilayahController::class, 'index'])->name('index');
                Route::post('/', [AdminWilayahController::class, 'store'])->name('store');
                Route::post('/import', [AdminWilayahController::class, 'import'])->name('import');
                Route::get('/export', [AdminWilayahController::class, 'export'])->name('export');
                Route::get('/{id}/edit', [AdminWilayahController::class, 'edit'])->name('edit');
                Route::put('/{id}', [AdminWilayahController::class, 'update'])->name('update');
                Route::delete('/{id}', [AdminWilayahController::class, 'destroy'])->name('destroy');
                Route::patch('/{id}/toggle', [AdminWilayahController::class, 'toggleAktif'])->name('toggle');
            });

            Route::prefix('master/skpd')->name('operator.bappeda.skpd.')->group(function () {
                Route::get('/', [AdminSkpdController::class, 'index'])->name('index');
                Route::post('/', [AdminSkpdController::class, 'store'])->name('store');
                Route::post('/import', [AdminSkpdController::class, 'import'])->name('import');
                Route::get('/export', [AdminSkpdController::class, 'export'])->name('export');
                Route::get('/{id}/edit', [AdminSkpdController::class, 'edit'])->name('edit');
                Route::put('/{id}', [AdminSkpdController::class, 'update'])->name('update');
                Route::delete('/{id}', [AdminSkpdController::class, 'destroy'])->name('destroy');
                Route::patch('/{id}/toggle', [AdminSkpdController::class, 'toggleAktif'])->name('toggle');
            });

            Route::prefix('master/kamus')->name('operator.bappeda.kamus.')->group(function () {
                Route::get('/', [\App\Http\Controllers\AdminKamusController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\AdminKamusController::class, 'store'])->name('store');
                
                // RUTE STATIS
                Route::get('/export', [\App\Http\Controllers\AdminKamusController::class, 'export'])->name('export');
                Route::post('/import', [\App\Http\Controllers\AdminKamusController::class, 'import'])->name('import');

                // Phase 4: Import Preview (2 langkah — preview dulu, baru commit)
                Route::post('/import/preview', [\App\Http\Controllers\AdminKamusController::class, 'importPreview'])
                    ->name('import-preview');
                Route::get('/import/preview/{uuid}', [\App\Http\Controllers\AdminKamusController::class, 'importPreviewShow'])
                    ->where('uuid', '[a-f0-9\-]+')
                    ->name('import-preview-show');
                Route::post('/import/commit', [\App\Http\Controllers\AdminKamusController::class, 'importCommit'])
                    ->name('import-commit');
                
                // TAMBAHKAN RUTE INI UNTUK GENERATE AI
                Route::post('/embed', [\App\Http\Controllers\AdminKamusController::class, 'generateEmbedding'])->name('embed');

                // RUTE DINAMIS
                Route::get('/{id}', [\App\Http\Controllers\AdminKamusController::class, 'show'])->where('id', '[0-9]+')->name('show');
                Route::get('/{id}/edit', [\App\Http\Controllers\AdminKamusController::class, 'edit'])->where('id', '[0-9]+')->name('edit');
                Route::put('/{id}', [\App\Http\Controllers\AdminKamusController::class, 'update'])->where('id', '[0-9]+')->name('update');
                Route::delete('/{id}', [\App\Http\Controllers\AdminKamusController::class, 'destroy'])->where('id', '[0-9]+')->name('destroy');
                Route::patch('/{id}/toggle', [\App\Http\Controllers\AdminKamusController::class, 'toggleAktif'])->where('id', '[0-9]+')->name('toggle');
            });

            Route::prefix('master/kategori')->name('operator.bappeda.kategori.')->group(function () {
                Route::get('/', [\App\Http\Controllers\AdminKategoriController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\AdminKategoriController::class, 'store'])->name('store');
                Route::patch('/{id}/toggle', [\App\Http\Controllers\AdminKategoriController::class, 'toggleAktif'])->name('toggle');
                Route::delete('/{id}', [\App\Http\Controllers\AdminKategoriController::class, 'destroy'])->name('destroy');
                Route::get('/export', [\App\Http\Controllers\AdminKategoriController::class, 'export'])->name('export');
                Route::post('/import', [\App\Http\Controllers\AdminKategoriController::class, 'import'])->name('import');
                Route::get('/{id}', [\App\Http\Controllers\AdminKategoriController::class, 'show'])->name('show');
            });

            /*
            Route::prefix('master/nomenklatur')->name('operator.bappeda.nomenklatur.')->group(function () {
                Route::get('/', [\App\Http\Controllers\AdminNomenklaturController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\AdminNomenklaturController::class, 'store'])->name('store');
            });
            */

            Route::prefix('master/user')->name('operator.bappeda.user.')->group(function () {
                Route::get('/', [\App\Http\Controllers\OperatorUserController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\OperatorUserController::class, 'store'])->name('store');
                 Route::delete('/{id}', [\App\Http\Controllers\OperatorUserController::class, 'destroy'])->name('destroy');
                Route::patch('/{id}/toggle', [\App\Http\Controllers\OperatorUserController::class, 'toggleAktif'])->name('toggle');
            });

            // === Manajemen Tahun Kamus (v17.0) ===
            Route::prefix('kamus-tahun')->name('operator.bappeda.kamus-tahun.')->group(function () {
                Route::get('/', [\App\Http\Controllers\KamusTahunController::class, 'index'])->name('index');
                Route::post('/clone', [\App\Http\Controllers\KamusTahunController::class, 'clone'])->name('clone');
                Route::post('/{tahun}/open', [\App\Http\Controllers\KamusTahunController::class, 'open'])
                    ->whereNumber('tahun')->name('open');
                Route::post('/{tahun}/close', [\App\Http\Controllers\KamusTahunController::class, 'close'])
                    ->whereNumber('tahun')->name('close');
                Route::post('/{tahun}/revert', [\App\Http\Controllers\KamusTahunController::class, 'revertToDraft'])
                    ->whereNumber('tahun')
                    ->name('revert');
            });
        });

        // --- Shared Operator (Notifikasi & Keluar) ---
        Route::post('/keluar', [OperatorAuthController::class, 'keluar'])->name('operator.keluar');
        Route::get('/notifikasi', [NotifikasiController::class, 'list'])->name('operator.notifikasi.list');
        Route::post('/notifikasi/{id}/read', [NotifikasiController::class, 'markRead'])->where('id', '[0-9]+')->name('operator.notifikasi.read');
        Route::post('/notifikasi/mark-all-read', [NotifikasiController::class, 'markAllRead'])->name('operator.notifikasi.mark-all-read');
});

/*
|--------------------------------------------------------------------------
| 5. SUPER ADMIN ROUTES (Manajemen Tenant / SaaS Provider)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:ADMIN'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminTenantController::class, 'index'])->name('tenant.index');
});

/*
|--------------------------------------------------------------------------
| 6. API ROUTES (Untuk AJAX / Dropdown Dinamis)
|--------------------------------------------------------------------------
*/
Route::prefix('api')->group(function () {
    // API Wilayah (Untuk Registrasi Warga)
    Route::get('/wilayah/kelurahan/{id_kecamatan}', function($id_kecamatan) {
        return response()->json(
            \App\Models\Wilayah::where('level', 'KELURAHAN')
                ->where('id_induk', $id_kecamatan)
                ->where('aktif', true)
                ->get(['id', 'nama'])
        );
    });

    // API SIPD (Untuk Cascading Dropdown Manajemen Kamus)
    /*
    Route::prefix('sipd')->group(function () {
        Route::get('/program/{id_bidang}', fn($id) => response()->json(\App\Models\Program::where('id_bidang_urusan', $id)->get(['id', 'nama'])));
        Route::get('/kegiatan/{id_program}', fn($id) => response()->json(\App\Models\Kegiatan::where('id_program', $id)->get(['id', 'nama'])));
        Route::get('/sub-kegiatan/{id_kegiatan}', fn($id) => response()->json(\App\Models\SubKegiatan::where('id_kegiatan', $id)->get(['id', 'nama'])));
        Route::get('/kategori/{id_sub}', fn($id) => response()->json(\App\Models\KategoriItem::where('id_sub_kegiatan', $id)->where('aktif', true)->get(['id', 'nama_kategori'])));
    });
    */
});

// --- SAAS ONBOARDING (Pendaftaran Pemda Baru) ---
Route::get('/daftar-pemda', [\App\Http\Controllers\SaaSController::class, 'registerForm'])->name('saas.register');
Route::post('/daftar-pemda', [\App\Http\Controllers\SaaSController::class, 'registerSubmit'])->name('saas.register.submit');