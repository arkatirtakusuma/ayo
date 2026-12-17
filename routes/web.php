<?php

use Illuminate\Support\Facades\Route;
use App\Enums\Role;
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
use App\Http\Controllers\AdminKategoriController;
use App\Http\Controllers\AdminTenantController;
use App\Http\Controllers\KamusTahunController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\OperatorUserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SaaSController;
use App\Http\Controllers\DashboardEksekutifController;
use App\Http\Controllers\EvaluasiRelevansiController;
use App\Http\Middleware\RequireTenant;

/*
|==========================================================================
| AYO — routes/web.php (v25.0 - Clean & Organized)
|==========================================================================
*/

// ==========================================
// 1. PUBLIC ROUTES (Tanpa Login)
// ==========================================
Route::get('/', function () {
    $hasError = request()->query('err') === 'tenant';
    if (auth()->check() && ! $hasError) {
        return auth()->user()->isWarga() ? redirect()->route('warga.beranda') : redirect()->route('operator.beranda');
    }
    if (app()->bound('tenant')) {
        $tenant = app('tenant');
        $tahunAktif = tahun_siklus_aktif();
        $masukTahun = \App\Models\Usulan::where('tahun_siklus', $tahunAktif)->count();
        $masukAll = \App\Models\Usulan::count();
        $statusVerif = ['DIVERIFIKASI', 'DITERUSKAN_KE_KECAMATAN', 'DITERUSKAN_KE_SKPD', 'DITINDAKLANJUTI', 'DITANGGAPI_BELUM_TINDAK', 'SELESAI', 'MASUK_REKAP_KOTA'];
        $verifTahun = \App\Models\Usulan::where('tahun_siklus', $tahunAktif)->whereIn('status', $statusVerif)->count();
        $verifAll = \App\Models\Usulan::whereIn('status', $statusVerif)->count();
        $statusTindak = ['DITINDAKLANJUTI', 'SELESAI', 'MASUK_REKAP_KOTA'];
        $tindakTahun = \App\Models\Usulan::where('tahun_siklus', $tahunAktif)->whereIn('status', $statusTindak)->count();
        $tindakAll = \App\Models\Usulan::whereIn('status', $statusTindak)->count();
        $totalSelesaiTahun = \App\Models\Usulan::where('tahun_siklus', $tahunAktif)->whereIn('status', ['SELESAI', 'MASUK_REKAP_KOTA'])->count();
        $tepatWaktuTahun = \App\Models\Usulan::where('tahun_siklus', $tahunAktif)->whereIn('status', ['SELESAI', 'MASUK_REKAP_KOTA'])->whereNotNull('sla_deadline')->whereColumn('updated_at', '<=', 'sla_deadline')->count();
        $persenTahun = $totalSelesaiTahun > 0 ? round(($tepatWaktuTahun / $totalSelesaiTahun) * 100) : 0;
        $totalSelesaiAll = \App\Models\Usulan::whereIn('status', ['SELESAI', 'MASUK_REKAP_KOTA'])->count();
        $tepatWaktuAll = \App\Models\Usulan::whereIn('status', ['SELESAI', 'MASUK_REKAP_KOTA'])->whereNotNull('sla_deadline')->whereColumn('updated_at', '<=', 'sla_deadline')->count();
        $persenAll = $totalSelesaiAll > 0 ? round(($tepatWaktuAll / $totalSelesaiAll) * 100) : 0;
        $stats = [
            'masuk_tahun' => $masukTahun, 'masuk_all' => $masukAll, 'verif_tahun' => $verifTahun, 'verif_all' => $verifAll,
            'tindak_tahun' => $tindakTahun, 'tindak_all' => $tindakAll, 'tepat_tahun' => $persenTahun, 'tepat_all' => $persenAll,
        ];
        return view('tenant-welcome', compact('tenant', 'stats'));
    }
    return view('welcome-ayo');
})->name('beranda');

Route::get('/geojson/{tenant}/{file}', function ($tenant, $file) {
    $path = public_path("storage/geojson/{$tenant}/{$file}");
    if (!\Illuminate\Support\Facades\File::exists($path)) { $path = public_path("geojson/{$tenant}/{$file}"); }
    if (!\Illuminate\Support\Facades\File::exists($path)) { abort(404); }
    return response()->file($path, ['Content-Type' => 'application/json', 'Access-Control-Allow-Origin' => '*']);
})->name('geojson.serve');

// Cek Status Usulan
Route::get('/cek-status', [CekStatusController::class, 'form'])->name('cek-status.form');
Route::get('/cek-status/api-usulan', [CekStatusController::class, 'apiUsulan'])->name('cek-status.api');
Route::post('/cek-status', [CekStatusController::class, 'cari'])->middleware('throttle:10,1')->name('cek-status.cari');
Route::get('/cek-status/{kode}', [CekStatusController::class, 'detail'])->where('kode', '[A-Za-z0-9\-]+')->name('cek-status.detail');

// Tatakala & Kamus Publik
Route::get('/jadwal-musrenbang', [CekStatusController::class, 'jadwal'])->name('jadwal.musrenbang');
Route::get('/kamus', [\App\Http\Controllers\KamusPublikController::class, 'index'])->name('kamus.publik.index');
Route::get('/kamus/{item}', [\App\Http\Controllers\KamusPublikController::class, 'show'])->whereNumber('item')->name('kamus.publik.show');
Route::get('/kamus/print', [\App\Http\Controllers\KamusPublikController::class, 'print'])->name('kamus.publik.print');

// Peta Usulan Publik
Route::get('/peta-usulan', [\App\Http\Controllers\PetaUsulanPublikController::class, 'index'])->name('publik.peta-usulan');
Route::get('/peta-usulan/iframe', [\App\Http\Controllers\PetaUsulanPublikController::class, 'iframe'])->name('publik.peta-usulan.iframe');
Route::get('/peta-usulan/api', [\App\Http\Controllers\PetaUsulanPublikController::class, 'api'])->name('publik.peta-usulan.api');
Route::get('/peta-usulan/geojson/{level}', [\App\Http\Controllers\PetaUsulanPublikController::class, 'getGeojson'])->name('publik.peta-usulan.geojson');
Route::get('/peta-usulan/wilayah-profile', [\App\Http\Controllers\PetaUsulanPublikController::class, 'getWilayahProfile'])->name('publik.peta-usulan.wilayah-profile');

// Profil & Notifikasi (Global)
Route::middleware(['auth', RequireTenant::class])->group(function () {
    Route::prefix('profil')->name('profil.')->group(function () {
        Route::get('/', [ProfileController::class, 'index'])->name('index');
        Route::put('/', [ProfileController::class, 'updateProfile'])->name('update');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
    });
    Route::prefix('notifikasi')->name('notifikasi.')->group(function () {
        Route::get('/', [NotifikasiController::class, 'list'])->name('list');
        Route::post('/{id}/read', [NotifikasiController::class, 'markRead'])->where('id', '[0-9]+')->name('read');
        Route::post('/mark-all-read', [NotifikasiController::class, 'markAllRead'])->name('mark-all-read');
    });
});
Route::post('/keluar', [WargaAuthController::class, 'keluar'])->middleware('auth')->name('keluar');

// ==========================================
// 2. AUTH ROUTES
// ==========================================
Route::middleware([RequireTenant::class])->group(function () {
    Route::get('/masuk', [WargaAuthController::class, 'form'])->name('warga.masuk');
    Route::post('/masuk/kirim-otp', [WargaAuthController::class, 'kirimOtp'])->name('warga.kirim-otp');
    Route::get('/masuk/verifikasi', [WargaAuthController::class, 'formVerifikasi'])->name('warga.verifikasi');
    Route::post('/masuk/verifikasi', [WargaAuthController::class, 'verifikasi'])->name('warga.verifikasi.submit');
    Route::post('/masuk/kirim-ulang', [WargaAuthController::class, 'kirimUlang'])->name('warga.kirim-ulang');
    Route::get('/daftar', [WargaAuthController::class, 'formDaftar'])->name('warga.daftar');
    Route::post('/daftar', [WargaAuthController::class, 'prosesDaftar'])->name('warga.daftar.submit');
    Route::get('/operator/masuk', [OperatorAuthController::class, 'form'])->name('operator.masuk');
    Route::post('/operator/masuk', [OperatorAuthController::class, 'masuk'])->name('operator.masuk.submit');
    
    // Lupa Password
    Route::get('/lupa-password', [\App\Http\Controllers\PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/lupa-password', [\App\Http\Controllers\PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\PasswordResetController::class, 'reset'])->name('password.update');
});

// ==========================================
// 3. WARGA ROUTES
// ==========================================
Route::middleware(['auth', 'role:WARGA', RequireTenant::class])->prefix('warga')->group(function () {
    Route::get('/beranda', [DashboardController::class, 'warga'])->name('warga.beranda');
    Route::get('/usulan/input', [WargaUsulanController::class, 'formInput'])->name('warga.usulan.input');
    Route::get('/usulan/konfirmasi', [WargaUsulanController::class, 'konfirmasi'])->name('warga.usulan.konfirmasi');
    Route::post('/usulan/rekomendasi', [WargaUsulanController::class, 'rekomendasi'])->name('warga.usulan.rekomendasi');
    Route::post('/usulan/simpan', [WargaUsulanController::class, 'simpan'])->name('warga.usulan.simpan');
    Route::get('/usulan/sukses/{kode}', [WargaUsulanController::class, 'sukses'])->where('kode', '[A-Za-z0-9\-]+')->name('warga.usulan.sukses');
    Route::post('/usulan/api-rekomendasi', [WargaUsulanController::class, 'apiRekomendasi'])->middleware('throttle:30,1')->name('warga.usulan.api-rekomendasi');
    Route::get('/usulan/{id}/edit', [WargaUsulanController::class, 'edit'])->name('warga.usulan.edit');
    Route::put('/usulan/{id}', [WargaUsulanController::class, 'update'])->name('warga.usulan.update');
    Route::delete('/usulan/{id}', [WargaUsulanController::class, 'destroy'])->name('warga.usulan.destroy');
    Route::post('/cek-status/{kode}/tanya', [CekStatusController::class, 'tanya'])->where('kode', '[A-Za-z0-9\-]+')->name('cek-status.tanya');
    Route::get('/konsep', [DashboardController::class, 'konsep'])->name('warga.konsep');
});

// ==========================================
// 4. OPERATOR ROUTES
// ==========================================
Route::middleware(['auth', 'role:OP_KELURAHAN,OP_KECAMATAN,OP_SKPD,BAPPEDA,ADMIN,EKSEKUTIF,DPR', RequireTenant::class])
    ->prefix('operator')->group(function () {

    Route::get('/beranda', function () {
        return match (auth()->user()->role) {
            Role::OP_KELURAHAN => redirect()->route('operator.kelurahan.semua'),
            Role::OP_KECAMATAN => redirect()->route('operator.kecamatan.semua'),
            Role::OP_SKPD      => redirect()->route('operator.skpd.semua'),
            Role::BAPPEDA, Role::ADMIN => redirect()->route('dashboard'),
            Role::EKSEKUTIF, Role::DPR => redirect()->route('eksekutif.ringkasan'),
            default => redirect()->route('operator.beranda.umum'),
        };
    })->name('operator.beranda');

    Route::get('/beranda/umum', [DashboardController::class, 'operator'])->name('operator.beranda.umum');

    // Operator Kelurahan
    Route::middleware('role:OP_KELURAHAN,ADMIN')->prefix('kelurahan')->group(function () {
        Route::get('/antrean', [OperatorKelurahanController::class, 'antrean'])->name('operator.kelurahan.antrean');
        Route::get('/semua', [OperatorKelurahanController::class, 'semua'])->name('operator.kelurahan.semua');
        Route::get('/konsep', [OperatorKelurahanController::class, 'konsep'])->name('operator.kelurahan.konsep');
        Route::get('/konsep/form/{tahun}', [OperatorKelurahanController::class, 'konsepForm'])->where('tahun', '[0-9]{4}')->name('operator.kelurahan.konsep.form');
        Route::post('/konsep/simpan', [OperatorKelurahanController::class, 'simpanKonsep'])->name('operator.kelurahan.konsep.simpan');
        Route::post('/konsep/permintaan/{id}/tanggapi', [OperatorKelurahanController::class, 'tanggapiPermintaan'])->where('id', '[0-9]+')->name('operator.kelurahan.konsep.tanggapi');
        Route::post('/konsep/kampung', [OperatorKelurahanController::class, 'simpanKampung'])->name('operator.kelurahan.konsep.kampung.simpan');
        Route::post('/konsep/kampung/{id}/hapus', [OperatorKelurahanController::class, 'hapusKampung'])->where('id', '[0-9]+')->name('operator.kelurahan.konsep.kampung.hapus');
        Route::post('/konsep/{id}/ajukan', [OperatorKelurahanController::class, 'ajukanKonsep'])->where('id', '[0-9]+')->name('operator.kelurahan.konsep.ajukan');
        Route::get('/usulan/{id}', [OperatorKelurahanController::class, 'detail'])->where('id', '[0-9]+')->name('operator.kelurahan.detail');
        Route::post('/usulan/{id}/putuskan', [OperatorKelurahanController::class, 'putuskan'])->where('id', '[0-9]+')->name('operator.kelurahan.putuskan');
        Route::post('/usulan/{id}/ubah-keputusan', [OperatorKelurahanController::class, 'ubahKeputusan'])->where('id', '[0-9]+')->name('operator.kelurahan.ubah-keputusan');
        Route::post('/usulan/{id}/tolak', [OperatorKelurahanController::class, 'tolak'])->where('id', '[0-9]+')->name('operator.kelurahan.tolak');
        Route::post('/usulan/{id}/batal-tolak', [OperatorKelurahanController::class, 'batalkanPenolakan'])->where('id', '[0-9]+')->name('operator.kelurahan.batal-tolak');
        Route::post('/usulan/{id}/kembalikan-warga', [OperatorKelurahanController::class, 'kembalikanWarga'])->where('id', '[0-9]+')->name('operator.kelurahan.kembalikan-warga');
        Route::get('/usulan/{id}/map-iframe', [OperatorKelurahanController::class, 'petaUsulanIframe'])->where('id', '[0-9]+')->name('operator.kelurahan.usulan.map');
        Route::get('/usulan/map-form-iframe', [OperatorKelurahanController::class, 'petaFormIframe'])->name('operator.kelurahan.usulan.map-form');
        Route::post('/usulan/simpan-inisiatif', [OperatorKelurahanController::class, 'simpanInisiatif'])->name('operator.kelurahan.usulan.simpan-inisiatif');
        Route::post('/usulan/update-inisiatif', [OperatorKelurahanController::class, 'updateInisiatif'])->name('operator.kelurahan.usulan.update-inisiatif');
        Route::delete('/usulan/{id}/hapus', [OperatorKelurahanController::class, 'hapusInisiatif'])->name('operator.kelurahan.usulan.hapus');
        Route::post('/usulan/{id}/jawab-pertanyaan/{pertanyaan_id}', [OperatorKelurahanController::class, 'jawabPertanyaan'])->where('id', '[0-9]+')->where('pertanyaan_id', '[0-9]+')->name('operator.kelurahan.jawab-pertanyaan');
        Route::get('/usulan/cetak-form1', [OperatorKelurahanController::class, 'cetakForm1'])->name('operator.kelurahan.cetak-form1');
        Route::get('/usulan/cetak-form2', [OperatorKelurahanController::class, 'cetakForm2'])->name('operator.kelurahan.cetak-form2');
        Route::get('/usulan/cetak-form2-2', [OperatorKelurahanController::class, 'cetakForm22'])->name('operator.kelurahan.cetak-form2-2');
        Route::get('/user', [OperatorUserController::class, 'index'])->name('operator.kelurahan.user.index');
        Route::post('/user', [OperatorUserController::class, 'store'])->name('operator.kelurahan.user.store');
        Route::put('/user/{id}', [OperatorUserController::class, 'update'])->where('id', '[0-9]+')->name('operator.kelurahan.user.update');
        Route::delete('/user/{id}', [OperatorUserController::class, 'destroy'])->where('id', '[0-9]+')->name('operator.kelurahan.user.destroy');
        Route::patch('/user/{id}/toggle', [OperatorUserController::class, 'toggleAktif'])->where('id', '[0-9]+')->name('operator.kelurahan.user.toggle');
        Route::get('/statistik', [OperatorKelurahanController::class, 'statistik'])->name('operator.kelurahan.statistik');
        Route::get('/cari-warga', [OperatorKelurahanController::class, 'cariWarga'])->name('operator.kelurahan.cari-warga');
    });

    // Operator Kecamatan
    Route::middleware('role:OP_KECAMATAN,ADMIN')->prefix('kecamatan')->group(function () {
        Route::get('/antrean', [OperatorKecamatanController::class, 'antrean'])->name('operator.kecamatan.antrean');
        Route::get('/semua', [OperatorKecamatanController::class, 'semua'])->name('operator.kecamatan.semua');
        Route::get('/usulan/{id}', [OperatorKecamatanController::class, 'detail'])->where('id', '[0-9]+')->name('operator.kecamatan.detail');
        Route::get('/usulan/map-form-iframe', [OperatorKecamatanController::class, 'petaFormIframe'])->name('operator.kecamatan.usulan.map-form');
        Route::post('/usulan/simpan-inisiatif', [OperatorKecamatanController::class, 'simpanInisiatif'])->name('operator.kecamatan.usulan.simpan-inisiatif');
        Route::post('/usulan/update-inisiatif', [OperatorKecamatanController::class, 'updateInisiatif'])->name('operator.kecamatan.usulan.update-inisiatif');
        Route::delete('/usulan/{id}/hapus', [OperatorKecamatanController::class, 'hapusInisiatif'])->name('operator.kecamatan.usulan.hapus');
        Route::post('/usulan/{id}/putuskan', [OperatorKecamatanController::class, 'putuskan'])->where('id', '[0-9]+')->name('operator.kecamatan.putuskan');
        Route::post('/usulan/{id}/ubah-keputusan', [OperatorKecamatanController::class, 'ubahKeputusan'])->where('id', '[0-9]+')->name('operator.kecamatan.ubah-keputusan');
        Route::post('/usulan/{id}/tolak', [OperatorKecamatanController::class, 'tolak'])->where('id', '[0-9]+')->name('operator.kecamatan.tolak');
        Route::post('/usulan/{id}/tarik', [OperatorKecamatanController::class, 'tarik'])->where('id', '[0-9]+')->name('operator.kecamatan.tarik');
        Route::post('/usulan/{id}/kembalikan-kelurahan', [OperatorKecamatanController::class, 'kembalikanKeKelurahan'])->where('id', '[0-9]+')->name('operator.kecamatan.kembalikan-kelurahan');
        Route::get('/usulan/{id}/map-iframe', [OperatorKecamatanController::class, 'petaUsulanIframe'])->where('id', '[0-9]+')->name('operator.kecamatan.usulan.map');
        Route::get('/konsep', [OperatorKecamatanController::class, 'konsep'])->name('operator.kecamatan.konsep');
        Route::get('/konsep/{id}', [OperatorKecamatanController::class, 'konsepDetail'])->where('id', '[0-9]+')->name('operator.kecamatan.konsep.detail');
        Route::post('/konsep/{id}/minta-perbaikan', [OperatorKecamatanController::class, 'mintaPerbaikan'])->where('id', '[0-9]+')->name('operator.kecamatan.konsep.minta');
        Route::post('/konsep/permintaan/{id}/teruskan', [\App\Http\Controllers\OperatorKecamatanController::class, 'teruskanKeKelurahan'])->name('operator.kecamatan.konsep.teruskan');
        Route::post('/konsep/{id}/verifikasi', [OperatorKecamatanController::class, 'verifikasiKonsep'])->where('id', '[0-9]+')->name('operator.kecamatan.konsep.verifikasi-konsep');
        Route::post('/konsep/permintaan/{id}/verifikasi', [OperatorKecamatanController::class, 'verifikasiPermintaan'])->where('id', '[0-9]+')->name('operator.kecamatan.konsep.verifikasi');
        Route::get('/user', [OperatorUserController::class, 'index'])->name('operator.kecamatan.user.index');
        Route::post('/user', [OperatorUserController::class, 'store'])->name('operator.kecamatan.user.store');
        Route::put('/user/{id}', [OperatorUserController::class, 'update'])->where('id', '[0-9]+')->name('operator.kecamatan.user.update');
        Route::delete('/user/{id}', [OperatorUserController::class, 'destroy'])->where('id', '[0-9]+')->name('operator.kecamatan.user.destroy');
        Route::patch('/user/{id}/toggle', [OperatorUserController::class, 'toggleAktif'])->where('id', '[0-9]+')->name('operator.kecamatan.user.toggle');
        Route::get('/statistik', [OperatorKecamatanController::class, 'statistik'])->name('operator.kecamatan.statistik');
        Route::get('/cetak-form3', [OperatorKecamatanController::class, 'cetakForm3'])->name('operator.kecamatan.cetak-form3');
        Route::get('/cari-warga', [OperatorKecamatanController::class, 'cariWarga'])->name('operator.kecamatan.cari-warga');
    });

    // Operator SKPD
    Route::middleware('role:OP_SKPD,ADMIN')->prefix('skpd')->group(function () {
        Route::get('/antrean', [OperatorSkpdController::class, 'antrean'])->name('operator.skpd.antrean');
        Route::get('/semua', [OperatorSkpdController::class, 'semua'])->name('operator.skpd.semua');
        Route::get('/penerusan/{id}', [OperatorSkpdController::class, 'detail'])->where('id', '[0-9]+')->name('operator.skpd.detail');
        Route::get('/penerusan/{id}/map-iframe', [OperatorSkpdController::class, 'petaUsulanIframe'])->where('id', '[0-9]+')->name('operator.skpd.usulan.map');
        Route::post('/penerusan/{id}/tanggapi-tindak-lanjut', [OperatorSkpdController::class, 'tanggapiTindakLanjut'])->where('id', '[0-9]+')->name('operator.skpd.tanggapi-tindak-lanjut');
        Route::post('/penerusan/{id}/tanggapi-tanpa-tindak', [OperatorSkpdController::class, 'tanggapiTanpaTindak'])->where('id', '[0-9]+')->name('operator.skpd.tanggapi-tanpa-tindak');
        Route::post('/penerusan/{id}/tolak', [OperatorSkpdController::class, 'tolak'])->where('id', '[0-9]+')->name('operator.skpd.tolak');
        Route::post('/penerusan/{id}/kembalikan', [OperatorSkpdController::class, 'kembalikan'])->where('id', '[0-9]+')->name('operator.skpd.kembalikan');
        Route::post('/penerusan/{id}/ajukan-perpanjangan', [OperatorSkpdController::class, 'ajukanPerpanjangan'])->where('id', '[0-9]+')->name('operator.skpd.ajukan-perpanjangan');
        Route::post('/penerusan/{id}/unggah-bukti-perbaikan', [OperatorSkpdController::class, 'unggahBuktiPerbaikan'])->where('id', '[0-9]+')->name('operator.skpd.unggah-bukti-perbaikan');
        Route::get('/statistik', [OperatorSkpdController::class, 'statistik'])->name('operator.skpd.statistik');
    });

    // BAPPEDA
    Route::middleware('role:BAPPEDA,ADMIN')->prefix('bappeda')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\DashboardBappedaController::class, 'ringkasanAnggaran'])->name('dashboard');
        Route::get('/dashboard/pergerakan-wilayah', [\App\Http\Controllers\DashboardBappedaController::class, 'pergerakanWilayah'])->name('dashboard.pergerakan-wilayah');
        // DRILL DOWN KATEGORI ANGGARAN
        Route::get('/dashboard/kategori-anggaran/{kode}', [\App\Http\Controllers\DashboardBappedaController::class, 'detailKategoriAnggaranGlobal'])->name('dashboard.kategori-anggaran-global');
        Route::get('/dashboard/kategori-anggaran/{kode}/kecamatan/{id}', [\App\Http\Controllers\DashboardBappedaController::class, 'detailKategoriAnggaranKecamatan'])->name('dashboard.kategori-anggaran-kecamatan');
        Route::get('/dashboard/kategori-anggaran/{kode}/kelurahan/{id}', [\App\Http\Controllers\DashboardBappedaController::class, 'detailKategoriAnggaranKelurahan'])->name('dashboard.kategori-anggaran-kelurahan');
        Route::get('/dashboard/kategori-anggaran/{kode}/kampung/{id}', [\App\Http\Controllers\DashboardBappedaController::class, 'detailKategoriAnggaranKampung'])->name('dashboard.kategori-anggaran-kampung');

        // DRILL DOWN KATEGORI KAMUS (SEKTORAL)
        Route::get('/dashboard/kategori-kamus/kecamatan/{kecamatan}/kategori/{kategori}', [\App\Http\Controllers\DashboardBappedaController::class, 'detailKategoriKamusKecamatan'])->name('dashboard.kategori-kamus-kecamatan');
        Route::get('/dashboard/kategori-kamus/kelurahan/{kelurahan}/kategori/{kategori}', [\App\Http\Controllers\DashboardBappedaController::class, 'detailKategoriKamusKelurahan'])->name('dashboard.kategori-kamus-kelurahan');
        Route::get('/dashboard/kategori-kamus/kampung/{kampung}/kategori/{kategori}', [\App\Http\Controllers\DashboardBappedaController::class, 'detailKategoriKamusKampung'])->name('dashboard.kategori-kamus-kampung');

        Route::get('/dashboard/kecamatan/{id}', [\App\Http\Controllers\DashboardBappedaController::class, 'detailKecamatan'])->name('dashboard.kecamatan');
        Route::get('/dashboard/kelurahan/{id}', [\App\Http\Controllers\DashboardBappedaController::class, 'detailKelurahan'])->name('dashboard.kelurahan');
        Route::get('/dashboard/kampung/{id}', [\App\Http\Controllers\DashboardBappedaController::class, 'detailKampung'])->name('dashboard.kampung');
        Route::get('/dashboard/kampung/{id}/kategori', [\App\Http\Controllers\DashboardBappedaController::class, 'detailKategori'])->name('dashboard.kategori');
        Route::get('/dashboard/usulan/{id}', [\App\Http\Controllers\DashboardBappedaController::class, 'detailUsulan'])->name('dashboard.usulan');
        Route::get('/dashboard/usulan/{id}/map', [\App\Http\Controllers\DashboardBappedaController::class, 'petaUsulanBappeda'])->name('dashboard.usulan.map');
        Route::get('/dashboard/map-form', [\App\Http\Controllers\DashboardBappedaController::class, 'petaFormBappeda'])->name('dashboard.map-form');
        Route::post('/dashboard/usulan/update', [\App\Http\Controllers\DashboardBappedaController::class, 'updateInisiatif'])->name('dashboard.usulan.update-inisiatif');

        // Laporan Ringkasan Anggaran
        Route::get('/dashboard/print/ringkasan-narasi', [\App\Http\Controllers\DashboardBappedaController::class, 'cetakRingkasanNarasi'])->name('dashboard.print.ringkasan-narasi');
        Route::get('/dashboard/print/ringkasan-lampiran', [\App\Http\Controllers\DashboardBappedaController::class, 'cetakRingkasanLampiran'])->name('dashboard.print.ringkasan-lampiran');

        // Laporan Pergerakan Wilayah
        Route::get('/dashboard/print/pergerakan-narasi', [\App\Http\Controllers\DashboardBappedaController::class, 'cetakPergerakanNarasi'])->name('dashboard.print.pergerakan-narasi');
        Route::get('/dashboard/print/pergerakan-lampiran', [\App\Http\Controllers\DashboardBappedaController::class, 'cetakPergerakanLampiran'])->name('dashboard.print.pergerakan-lampiran');

        Route::get('/dashboard/print/form1/{kelurahan}', [\App\Http\Controllers\DashboardBappedaController::class, 'cetakForm1'])->whereNumber('kelurahan')->name('dashboard.print.form1');
        Route::get('/dashboard/print/form2/{kelurahan}', [\App\Http\Controllers\DashboardBappedaController::class, 'cetakForm2'])->whereNumber('kelurahan')->name('dashboard.print.form2');
        Route::get('/dashboard/print/form2-2/{kelurahan}', [\App\Http\Controllers\DashboardBappedaController::class, 'cetakForm22'])->whereNumber('kelurahan')->name('dashboard.print.form2-2');
        Route::get('/dashboard/print/form3/{kecamatan}', [\App\Http\Controllers\DashboardBappedaController::class, 'cetakForm3'])->whereNumber('kecamatan')->name('dashboard.print.form3');
        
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
        Route::post('/rekap-kota/{id}/catatan-tapd', [BappedaController::class, 'simpanCatatanTapd'])->name('rekap-kota.catatan-tapd');
        Route::post('/rekap-kota/{id}/hasil-musrenbang', [BappedaController::class, 'simpanHasilMusrenbang'])->name('rekap-kota.hasil-musrenbang');
        Route::get('/rekap-kota/arsip', [BappedaController::class, 'arsipRekapKota'])->name('rekap-kota.arsip');
        Route::post('/rekap-kota/{id}/tidak-layak', [BappedaController::class, 'simpanTidakLayak'])->name('rekap-kota.tidak-layak');
        Route::post('/rekap-kota/{id}/arsipkan-ditolak', [BappedaController::class, 'arsipkanDitolak'])->name('rekap-kota.arsipkan-ditolak');
        Route::post('/rekap-kota/{id}/batalkan-penolakan', [BappedaController::class, 'batalkanPenolakan'])->name('rekap-kota.batalkan-penolakan');
        Route::get('/rekap-kota/{id}/detail', [BappedaController::class, 'detailRekapKota'])->name('rekap-kota.detail');
        Route::get('/rekap-kota/{id}/detail-iframe', [BappedaController::class, 'detailRekapKotaIframe'])->name('rekap-kota.detail-iframe');
        Route::post('/rekap-kota/{id}/kembalikan', [BappedaController::class, 'kembalikanKeWilayah'])->name('rekap-kota.kembalikan');

        Route::get('/visi-misi', [\App\Http\Controllers\VisiMisiController::class, 'index'])->name('operator.bappeda.visi-misi.index');
        Route::post('/visi-misi', [\App\Http\Controllers\VisiMisiController::class, 'store'])->name('operator.bappeda.visi-misi.store');
        Route::put('/visi-misi/{visiMisi}', [\App\Http\Controllers\VisiMisiController::class, 'update'])->name('operator.bappeda.visi-misi.update');
        Route::get('/visi-misi/{visiMisi}', [\App\Http\Controllers\VisiMisiController::class, 'show'])->name('operator.bappeda.visi-misi.show');
        Route::delete('/visi-misi/{visiMisi}', [\App\Http\Controllers\VisiMisiController::class, 'destroy'])->name('operator.bappeda.visi-misi.destroy');

        Route::get('/evaluasi-relevansi', [EvaluasiRelevansiController::class, 'index'])->name('operator.bappeda.evaluasi-relevansi.index');
        Route::post('/evaluasi-relevansi/{konsep}/analisis', [EvaluasiRelevansiController::class, 'analisis'])->name('operator.bappeda.evaluasi-relevansi.analisis');
        Route::post('/evaluasi-relevansi/{konsep}/sinkronisasi-ai', [EvaluasiRelevansiController::class, 'sinkronisasiAi'])->name('operator.bappeda.evaluasi-relevansi.sinkronisasi-ai'); // <-- RUTE BARU

        Route::get('/setting', [BappedaController::class, 'settingSiklus'])->name('operator.bappeda.setting');
        Route::post('/setting', [BappedaController::class, 'updateSettingSiklus'])->name('operator.bappeda.setting.update');
        Route::get('/setting/email', [\App\Http\Controllers\PengaturanEmailController::class, 'index'])->name('operator.bappeda.setting.email');
        Route::put('/setting/email', [\App\Http\Controllers\PengaturanEmailController::class, 'update'])->name('operator.bappeda.setting.email.update');
        Route::post('/setting/email/test', [\App\Http\Controllers\PengaturanEmailController::class, 'testConnection'])->name('operator.bappeda.setting.email.test');
        Route::get('/setting/umum', [\App\Http\Controllers\PengaturanUmumController::class, 'index'])->name('setting.umum.index');
        Route::post('/setting/umum', [\App\Http\Controllers\PengaturanUmumController::class, 'update'])->name('setting.umum.update');
        Route::post('/setting/umum/sync-kategori', [\App\Http\Controllers\PengaturanUmumController::class, 'sinkronisasiKategori'])->name('setting.umum.sync-kategori');

        // Pengaturan Kredensial AI & API
        Route::get('/pengaturan-ai', [\App\Http\Controllers\PengaturanAiController::class, 'index'])->name('pengaturan-ai.index');
        Route::post('/pengaturan-ai/update', [\App\Http\Controllers\PengaturanAiController::class, 'update'])->name('pengaturan-ai.update');
        Route::post('/pengaturan-ai/reset/{field}', [\App\Http\Controllers\PengaturanAiController::class, 'reset'])->name('pengaturan-ai.reset');

        // 3 Route baru untuk Re-embed (Job & Worker)
        Route::post('/pengaturan-ai/reembed', [\App\Http\Controllers\PengaturanAiController::class, 'reembed'])->name('pengaturan-ai.reembed');
        Route::get('/pengaturan-ai/progress', [\App\Http\Controllers\PengaturanAiController::class, 'checkReembedProgress'])->name('pengaturan-ai.progress');
        Route::get('/pengaturan-ai/run-worker', [\App\Http\Controllers\PengaturanAiController::class, 'runWorker'])->name('pengaturan-ai.run-worker');
        
        Route::middleware('role:BAPPEDA')->prefix('setting')->group(function () {
            Route::get('/pagu', [\App\Http\Controllers\SettingPaguController::class, 'index'])->name('setting.pagu.index');
            Route::post('/pagu', [\App\Http\Controllers\SettingPaguController::class, 'simpan'])->name('setting.pagu.simpan');
        });

        Route::prefix('kamus-tahun')->name('operator.bappeda.kamus-tahun.')->group(function () {
            Route::get('/', [KamusTahunController::class, 'index'])->name('index');
            Route::post('/clone', [KamusTahunController::class, 'clone'])->name('clone');
            Route::post('/{tahun}/open', [KamusTahunController::class, 'open'])->whereNumber('tahun')->name('open');
            Route::post('/{tahun}/close', [KamusTahunController::class, 'close'])->whereNumber('tahun')->name('close');
            Route::post('/{tahun}/revert', [KamusTahunController::class, 'revertToDraft'])->whereNumber('tahun')->name('revert');
            Route::delete('/{tahun}', [KamusTahunController::class, 'destroy'])->whereNumber('tahun')->name('destroy');
            Route::get('/item/{id}/timeline', [KamusTahunController::class, 'timeline'])->whereNumber('id')->name('timeline');
        });

        Route::prefix('master/wilayah')->name('operator.bappeda.wilayah.')->group(function () {
            Route::get('/', [AdminWilayahController::class, 'index'])->name('index');
            Route::post('/', [AdminWilayahController::class, 'store'])->name('store');
            Route::post('/import', [AdminWilayahController::class, 'import'])->name('import');
            Route::get('/export', [AdminWilayahController::class, 'export'])->name('export');
            Route::get('/{id}/edit', [AdminWilayahController::class, 'edit'])->where('id', '[0-9]+')->name('edit');
            Route::put('/{id}', [AdminWilayahController::class, 'update'])->where('id', '[0-9]+')->name('update');
            Route::delete('/{id}', [AdminWilayahController::class, 'destroy'])->where('id', '[0-9]+')->name('destroy');
            Route::patch('/{id}/toggle', [AdminWilayahController::class, 'toggleAktif'])->where('id', '[0-9]+')->name('toggle');
        });

        Route::prefix('master/skpd')->name('operator.bappeda.skpd.')->group(function () {
            Route::get('/', [AdminSkpdController::class, 'index'])->name('index');
            Route::post('/', [AdminSkpdController::class, 'store'])->name('store');
            Route::post('/import', [AdminSkpdController::class, 'import'])->name('import');
            Route::get('/export', [AdminSkpdController::class, 'export'])->name('export');
            Route::get('/{id}/edit', [AdminSkpdController::class, 'edit'])->where('id', '[0-9]+')->name('edit');
            Route::put('/{id}', [AdminSkpdController::class, 'update'])->where('id', '[0-9]+')->name('update');
            Route::delete('/{id}', [AdminSkpdController::class, 'destroy'])->where('id', '[0-9]+')->name('destroy');
            Route::patch('/{id}/toggle', [AdminSkpdController::class, 'toggleAktif'])->where('id', '[0-9]+')->name('toggle');
        });

        Route::prefix('master/kamus')->name('operator.bappeda.kamus.')->group(function () {
            Route::get('/', [AdminKamusController::class, 'index'])->name('index');
            Route::post('/', [AdminKamusController::class, 'store'])->name('store');
            Route::get('/export', [AdminKamusController::class, 'export'])->name('export');
            Route::post('/import', [AdminKamusController::class, 'import'])->name('import');
            Route::post('/import/preview', [AdminKamusController::class, 'importPreview'])->name('import-preview');
            Route::get('/import/preview/{uuid}', [AdminKamusController::class, 'importPreviewShow'])->where('uuid', '[a-f0-9\-]+')->name('import-preview-show');
            Route::post('/import/commit', [AdminKamusController::class, 'importCommit'])->name('import-commit');
            Route::post('/embed', [AdminKamusController::class, 'generateEmbedding'])->name('embed');
            Route::get('/{id}', [AdminKamusController::class, 'show'])->where('id', '[0-9]+')->name('show');
            Route::get('/{id}/edit', [AdminKamusController::class, 'edit'])->where('id', '[0-9]+')->name('edit');
            Route::put('/{id}', [AdminKamusController::class, 'update'])->where('id', '[0-9]+')->name('update');
            Route::delete('/{id}', [AdminKamusController::class, 'destroy'])->where('id', '[0-9]+')->name('destroy');
            Route::patch('/{id}/toggle', [AdminKamusController::class, 'toggleAktif'])->where('id', '[0-9]+')->name('toggle');
        });

        Route::prefix('master/kategori')->name('operator.bappeda.kategori.')->group(function () {
            Route::get('/', [AdminKategoriController::class, 'index'])->name('index');
            Route::post('/', [AdminKategoriController::class, 'store'])->name('store');
            Route::put('/{id}', [AdminKategoriController::class, 'update'])->where('id', '[0-9]+')->name('update');
            Route::patch('/{id}/toggle', [AdminKategoriController::class, 'toggleAktif'])->where('id', '[0-9]+')->name('toggle');
            Route::delete('/{id}', [AdminKategoriController::class, 'destroy'])->where('id', '[0-9]+')->name('destroy');
            Route::get('/export', [AdminKategoriController::class, 'export'])->name('export');
            Route::post('/import', [AdminKategoriController::class, 'import'])->name('import');
            Route::get('/{id}', [AdminKategoriController::class, 'show'])->where('id', '[0-9]+')->name('show');
        });

        Route::prefix('master/user')->name('operator.bappeda.user.')->group(function () {
            Route::get('/', [OperatorUserController::class, 'index'])->name('index');
            Route::post('/', [OperatorUserController::class, 'store'])->name('store');
            Route::put('/{id}', [OperatorUserController::class, 'update'])->where('id', '[0-9]+')->name('update');
            Route::delete('/{id}', [OperatorUserController::class, 'destroy'])->where('id', '[0-9]+')->name('destroy');
            Route::patch('/{id}/toggle', [OperatorUserController::class, 'toggleAktif'])->where('id', '[0-9]+')->name('toggle');
        });

        Route::prefix('master/sektoral')->name('operator.bappeda.sektoral.')->group(function () {
            Route::get('/', [\App\Http\Controllers\AdminSektoralController::class, 'index'])->name('index');
            Route::post('/tarik-opd', [\App\Http\Controllers\AdminSektoralController::class, 'tarikOpd'])->name('tarik-opd');
            Route::post('/sync', [App\Http\Controllers\AdminSektoralController::class, 'syncOpd'])->name('sync');
            Route::post('/cancel', [App\Http\Controllers\AdminSektoralController::class, 'batalkanSync'])->name('cancel');
            Route::get('/run-worker', [App\Http\Controllers\AdminSektoralController::class, 'runWorker'])->name('run-worker');
            Route::get('/progress', [\App\Http\Controllers\AdminSektoralController::class, 'checkProgress'])->name('progress');
            Route::post('/dismiss-progress', [\App\Http\Controllers\AdminSektoralController::class, 'dismissProgress'])->name('dismiss-progress');
            Route::get('/log', [\App\Http\Controllers\AdminSektoralController::class, 'log'])->name('log');
            Route::patch('/{id}/toggle', [\App\Http\Controllers\AdminSektoralController::class, 'togglePrioritas'])->name('toggle');
            
            // Route Dataset
            Route::get('/opd/{opdId}/datasets', [\App\Http\Controllers\AdminSektoralController::class, 'datasets'])->name('datasets');

            // Route Dataset Lokal (statis — ditaruh sebelum route dinamis)
            Route::get('/dataset-lokal', [App\Http\Controllers\AdminSektoralController::class, 'datasetLokal'])->name('dataset-lokal');
            Route::post('/dataset-lokal/simpan', [App\Http\Controllers\AdminSektoralController::class, 'simpanDatasetLokal'])->name('dataset-lokal.simpan');
            Route::delete('/dataset-lokal/{id}', [App\Http\Controllers\AdminSektoralController::class, 'hapusDatasetLokal'])->name('dataset-lokal.hapus');
            Route::post('/dataset/{dataset_id}/sync', [\App\Http\Controllers\AdminSektoralController::class, 'syncDataset'])->name('dataset.sync');

            // Route Input Data Manual (Fase 11)
            Route::post('/dataset/{dataset_id}/nilai-manual', [\App\Http\Controllers\AdminSektoralController::class, 'simpanNilaiManual'])->name('nilai-manual.simpan');
            Route::post('/dataset/{dataset_id}/indikator-manual', [\App\Http\Controllers\AdminSektoralController::class, 'simpanIndikatorManual'])->name('indikator-manual.simpan');
            Route::delete('/dataset/{dataset_id}/data-manual/{tipe}/{id}', [\App\Http\Controllers\AdminSektoralController::class, 'hapusDataManual'])->name('data-manual.hapus');
            Route::post('/dataset/{dataset_id}/edit-metadata', [\App\Http\Controllers\AdminSektoralController::class, 'editMetadata'])->name('edit-metadata.simpan');

            
            Route::get('/dataset/{dataset_id}', [\App\Http\Controllers\AdminSektoralController::class, 'datasetDetail'])->name('dataset-detail');

            Route::get('/mapping', [App\Http\Controllers\AdminSektoralController::class, 'mapping'])->name('mapping');
            Route::post('/mapping/simpan', [App\Http\Controllers\AdminSektoralController::class, 'simpanMapping'])->name('mapping.simpan');
            Route::delete('/mapping/{id}', [App\Http\Controllers\AdminSektoralController::class, 'hapusMapping'])->name('mapping.hapus');
            Route::put('/mapping/{id}', [\App\Http\Controllers\AdminSektoralController::class, 'updateMapping'])->name('mapping.update');

            // Fase 14: Integrasi BPS
            Route::get('/bps', [\App\Http\Controllers\AdminSektoralController::class, 'bpsIndex'])->name('bps.index');
            Route::get('/bps/available-tables', [\App\Http\Controllers\AdminSektoralController::class, 'bpsAvailableTables'])->name('bps.available-tables');
            Route::post('/bps/simpan', [\App\Http\Controllers\AdminSektoralController::class, 'bpsSimpan'])->name('bps.simpan');
            Route::post('/bps/{mappingId}/sync', [\App\Http\Controllers\AdminSektoralController::class, 'bpsSync'])->name('bps.sync');
            Route::delete('/bps/{mappingId}', [\App\Http\Controllers\AdminSektoralController::class, 'bpsHapus'])->name('bps.hapus');

            // Fase 15: BPS Dinamis
            Route::get('/bps-dinamis', [\App\Http\Controllers\AdminSektoralController::class, 'bpsDinamisIndex'])->name('bps-dinamis.index');
            Route::get('/bps-dinamis/ajax-variables', [\App\Http\Controllers\AdminSektoralController::class, 'bpsDinamisAjaxVariables'])->name('bps-dinamis.ajax-variables');
            Route::post('/bps-dinamis/simpan', [\App\Http\Controllers\AdminSektoralController::class, 'bpsDinamisSimpan'])->name('bps-dinamis.simpan');
            Route::post('/bps-dinamis/{id}/sync', [\App\Http\Controllers\AdminSektoralController::class, 'bpsDinamisSync'])->name('bps-dinamis.sync');
            Route::delete('/bps-dinamis/{id}', [\App\Http\Controllers\AdminSektoralController::class, 'bpsDinamisHapus'])->name('bps-dinamis.hapus');

            // Fase 20C: Auto-Map Sektoral
            Route::prefix('auto-map')->name('auto-map.')->group(function () {
                Route::get('/', [\App\Http\Controllers\AutoMapSektoralController::class, 'index'])->name('index');
                Route::post('/trigger', [\App\Http\Controllers\AutoMapSektoralController::class, 'trigger'])->name('trigger');
                Route::get('/progress', [\App\Http\Controllers\AutoMapSektoralController::class, 'progress'])->name('progress');
                Route::get('/run-worker', [\App\Http\Controllers\AutoMapSektoralController::class, 'runWorker'])->name('run-worker');
                Route::post('/cancel', [\App\Http\Controllers\AutoMapSektoralController::class, 'cancel'])->name('cancel');
                Route::post('/approve-all', [\App\Http\Controllers\AutoMapSektoralController::class, 'approveAll'])->name('approve-all');
                Route::post('/reject-all', [\App\Http\Controllers\AutoMapSektoralController::class, 'rejectAll'])->name('reject-all');
                Route::post('/{id}/approve', [\App\Http\Controllers\AutoMapSektoralController::class, 'approve'])->name('approve');
                Route::post('/{id}/reject', [\App\Http\Controllers\AutoMapSektoralController::class, 'reject'])->name('reject');
                Route::post('/{id}/update', [\App\Http\Controllers\AutoMapSektoralController::class, 'updateSuggestion'])->name('update');
                Route::post('/{id}/cancel-approval', [\App\Http\Controllers\AutoMapSektoralController::class, 'cancelApproval'])->name('cancel-approval');
                Route::post('/{id}/cancel-rejection', [\App\Http\Controllers\AutoMapSektoralController::class, 'cancelRejection'])->name('cancel-rejection');
            });
        });
    });

    Route::post('/keluar', [OperatorAuthController::class, 'keluar'])->name('operator.keluar');
    Route::get('/peta-usulan', [\App\Http\Controllers\PetaUsulanController::class, 'index'])->name('operator.peta-usulan');
    Route::get('/peta-usulan/api', [\App\Http\Controllers\PetaUsulanController::class, 'api'])->name('operator.peta-usulan.api');
    Route::get('/peta-usulan/wilayah-profile', [\App\Http\Controllers\PetaUsulanController::class, 'getWilayahProfile'])->name('operator.peta-usulan.wilayah-profile');
    Route::get('/peta-usulan/iframe', [\App\Http\Controllers\PetaUsulanController::class, 'iframe'])->name('operator.peta-usulan.iframe');
});

// ==========================================
// 5. SUPER ADMIN ROUTES (SaaS Provider)
// ==========================================
Route::middleware(['auth', 'role:ADMIN'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminTenantController::class, 'index'])->name('tenant.index');
    Route::get('/tenant', [AdminTenantController::class, 'index']);
    Route::post('/tenant', [AdminTenantController::class, 'store'])->name('tenant.store');
    Route::put('/tenant/{tenant}', [AdminTenantController::class, 'update'])->name('tenant.update');
    Route::delete('/tenant/{tenant}', [AdminTenantController::class, 'destroy'])->name('tenant.destroy');
    Route::patch('/tenant/{tenant}/toggle', [AdminTenantController::class, 'toggleAktif'])->name('tenant.toggle');
});

// ==========================================
// 6. API ROUTES (AJAX)
// ==========================================
Route::prefix('api')->group(function () {
    Route::get('/wilayah/kelurahan/{id_kecamatan}', function ($id_kecamatan) {
        return response()->json(
            \App\Models\Wilayah::where('level', 'KELURAHAN')->where('id_induk', $id_kecamatan)->where('aktif', true)->get(['id', 'nama'])
        );
    });
});

// ==========================================
// 7. SAAS ONBOARDING
// ==========================================
Route::get('/daftar-pemda', [SaaSController::class, 'registerForm'])->name('saas.register');
Route::post('/daftar-pemda', [SaaSController::class, 'registerSubmit'])->name('saas.register.submit');

// ==========================================
// 8A. EKSEKUTIF ROUTES (Bisa diakses Kepala Daerah, TAPD, DPR)
// ==========================================
Route::middleware(['auth', 'role:EKSEKUTIF,DPR,BAPPEDA,ADMIN', RequireTenant::class])
    ->prefix('eksekutif')->name('eksekutif.')->group(function () {
    Route::get('/ringkasan', [DashboardEksekutifController::class, 'ringkasan'])->name('ringkasan');
    Route::get('/peta', [DashboardEksekutifController::class, 'peta'])->name('peta');
    Route::get('/semua-isu', [DashboardEksekutifController::class, 'semuaIsu'])->name('semua-isu');
    Route::get('/isu/{namaIsu}', [DashboardEksekutifController::class, 'detailIsu'])->name('detail-isu');
    
    Route::get('/sla', [DashboardEksekutifController::class, 'sla'])->name('sla');
    Route::post('/sla/nudge/{id_skpd}', [DashboardEksekutifController::class, 'nudge'])->name('sla.nudge');
    Route::get('/wilayah-profile', [DashboardEksekutifController::class, 'getWilayahProfile'])->name('wilayah-profile');
    Route::get('/api/insight-global', [DashboardEksekutifController::class, 'apiInsightGlobal'])->name('api.insight-global');
    Route::get('/insight', [DashboardEksekutifController::class, 'tampilkanInsight'])->name('insight');
    Route::post('/ringkasan/bekukan', [DashboardEksekutifController::class, 'bekukanLaporan'])->name('ringkasan.bekukan');
    Route::get('/ringkasan/cetak-pdf', [DashboardEksekutifController::class, 'cetakPdf'])->name('ringkasan.cetak-pdf');
    Route::delete('/ringkasan/hapus-versi/{id}', [DashboardEksekutifController::class, 'hapusVersi'])->name('ringkasan.hapus-versi');

    Route::get('/insight-sektoral', [DashboardEksekutifController::class, 'insightSektoral'])->name('insight-sektoral');

    // Fase 13: Analisis Tematik Bebas
    Route::get('/analisis-tematik', [DashboardEksekutifController::class, 'analisisTematik'])->name('analisis-tematik');
    Route::get('/analisis-tematik/filter-options', [DashboardEksekutifController::class, 'filterOptionsTematik'])->name('analisis-tematik.filter-options');
    Route::get('/analisis-tematik/{id}', [DashboardEksekutifController::class, 'viewAnalisisTematik'])->name('analisis-tematik.view');
    Route::post('/analisis-tematik/proses', [DashboardEksekutifController::class, 'prosesAnalisisTematik'])->name('analisis-tematik.proses');
    Route::post('/analisis-tematik/{id}/refresh', [DashboardEksekutifController::class, 'refreshAnalisisTematik'])->name('analisis-tematik.refresh');
    Route::delete('/analisis-tematik/{id}', [DashboardEksekutifController::class, 'hapusRiwayatTematik'])->name('analisis-tematik.hapus');
});

// ==========================================
// 8B. BAPPEDA DASHBOARD ROUTES (HANYA BAPPEDA & ADMIN)
// URL Prefix diubah ke /operator/bappeda, tapi Nama Route TETAP eksekutif.*
// ==========================================
Route::middleware(['auth', 'role:BAPPEDA,ADMIN', RequireTenant::class])
    ->prefix('operator/bappeda')->name('eksekutif.')->group(function () {
    
    // Analisis AI & Isu
    Route::get('/analisis', [DashboardEksekutifController::class, 'analisis'])->name('analisis');
    Route::get('/analisis/perencanaan', [DashboardEksekutifController::class, 'analisisPerencanaan'])->name('analisis.perencanaan');
    Route::get('/analisis/kampung', [DashboardEksekutifController::class, 'analisisKampung'])->name('analisis.kampung');
    
    // Perbandingan & Cascading
    Route::get('/perbandingan-periode', [DashboardEksekutifController::class, 'perbandinganPeriode'])->name('perbandingan-periode');
    Route::get('/cascading-alignment', [DashboardEksekutifController::class, 'cascadingAlignment'])->name('cascading-alignment');
    Route::get('/cascading-alignment/sasaran/{sasaran}', [DashboardEksekutifController::class, 'cascadingSasaran'])->name('cascading-sasaran');
    Route::get('/cascading-alignment/kelurahan/{kelurahan}', [DashboardEksekutifController::class, 'cascadingKelurahan'])->name('cascading-kelurahan');
    
    // Sasaran Khusus
    Route::get('/sasaran-khusus', [DashboardEksekutifController::class, 'sasaranKhusus'])->name('sasaran-khusus');
});