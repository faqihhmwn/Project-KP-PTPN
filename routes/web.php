<?php

use App\Enums\JenisLaporan;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ObatController;
use App\Http\Controllers\RekapitulasiObatController;
use App\Http\Controllers\RekapitulasiExportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AnalisisObatController;
use App\Http\Controllers\Admin\AdminObatController;
use App\Http\Controllers\Admin\AdminRekapitulasiObatController;
use App\Http\Controllers\Rekap\RegionalController;
use App\Http\Controllers\Rekap\KapitasiController;
use App\Http\Controllers\Rekap\BpjsController;

use App\Http\Controllers\PenerimaanObatController;


Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth:web,admin')
    ->name('dashboard');

Route::post('/dashboard/validate-period', [DashboardController::class, 'validatePeriod'])
    ->middleware('admin')
    ->name('dashboard.validate');

Route::post('/dashboard/unvalidate-period', [DashboardController::class, 'unvalidatePeriod'])
    ->middleware('admin')
    ->name('dashboard.unvalidate');

Route::get('/dashboard/export-rekap', [DashboardController::class, 'exportRekap'])
    ->middleware('auth:web,admin')
    ->name('dashboard.export-rekap');

Route::get('/', function () {
    return redirect('/dashboard');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

require __DIR__ . '/auth.php';

// Laporan kesehatan: satu set route yang sama untuk setiap jenis laporan
foreach (JenisLaporan::cases() as $jenis) {
    Route::prefix("laporan/{$jenis->slug()}")->middleware('auth:web,admin')->name("laporan.{$jenis->slug()}.")
        ->controller($jenis->controller())
        ->group(function () use ($jenis) {
            Route::get('/', 'index')->name('index');
            Route::post('/store', 'store')->name('store');
            Route::put('/update/{id}', 'update')->name('update');
            Route::post('/approve', 'approve')->middleware('admin')->name('approve');
            Route::post('/unapprove', 'unapprove')->middleware('admin')->name('unapprove');
            Route::get('/export', 'export')->name('export');

            // Laporan lain sengaja tidak bisa dihapus
            if (in_array($jenis, [JenisLaporan::Kependudukan, JenisLaporan::KategoriKhusus])) {
                Route::delete('/destroy/{id}', 'destroy')->middleware('admin')->name('destroy');
            }
        });
}

// Obat Routes
Route::prefix('obat')->name('obat.')->group(function () {
    // Halaman kerja unit: memakai unit_id dari akun guard web
    Route::middleware('auth:web')->group(function () {
        Route::get('/dashboard', [ObatController::class, 'dashboard'])->name('dashboard');
        Route::get('/create', [ObatController::class, 'create'])->name('create');
        Route::post('/', [ObatController::class, 'store'])->name('store');

        // Rekapitulasi
        Route::post('/rekapitulasi-obat/input-harian', [RekapitulasiObatController::class, 'storeOrUpdate'])->name('rekapitulasi-obat.input-harian');
        Route::get('/rekapitulasi/bulanan', [ObatController::class, 'rekapitulasi'])->name('rekapitulasi');
        Route::get('/export', [RekapitulasiExportController::class, 'export'])->name('export');

        // Penerimaan Obat
        Route::post('/obat/penerimaan/store', [PenerimaanObatController::class, 'store'])->name('penerimaan.store');

        // Analisis Obat
        Route::get('/obat/analisis-obat', [AnalisisObatController::class, 'index'])->name('analisis.obat');
        Route::get('/obat/analisis-obat/export', [AnalisisObatController::class, 'export'])->name('analisis.obat.export');
    });

    // Per obat: unit hanya obat miliknya, admin boleh semua (lihat MembatasiAksesUnit)
    Route::middleware('auth:web,admin')->group(function () {
        Route::get('/', [ObatController::class, 'index'])->name('index');
        Route::get('/{obat}', [ObatController::class, 'show'])->name('show')->whereNumber('obat');
        Route::get('/{obat}/edit', [ObatController::class, 'edit'])->name('edit')->whereNumber('obat');
        Route::put('/{obat}', [ObatController::class, 'update'])->name('update')->whereNumber('obat');
        Route::delete('/{obat}', [ObatController::class, 'destroy'])->name('destroy')->whereNumber('obat');
        Route::get('/{obat}/rekapitulasi', [ObatController::class, 'showRekapitulasi'])->name('rekapitulasi.detail')->whereNumber('obat');
    });
});

// REKAPITULASI BIAYA
Route::prefix('rekap')->middleware('admin')->name('rekap.')->group(function () {

    // Regional
    Route::prefix('regional')->name('regional.')->group(function () {
        Route::get('/', [RegionalController::class, 'index'])->name('index');
        Route::post('/', [RegionalController::class, 'store'])->name('store');
        Route::put('/{tahun}/{bulan_id}', [RegionalController::class, 'update'])->name('update');
        Route::delete('/{tahun}/{bulan_id}', [RegionalController::class, 'destroy'])->name('destroy');
        Route::put('/{tahun}/{bulan_id}/validate', [RegionalController::class, 'validateRekap'])->name('validate');
        Route::post('biaya-tersedia', [RegionalController::class, 'storeOrUpdateBiayaTersedia'])->name('biayaTersedia.storeOrUpdate');
        Route::delete('biaya-tersedia/{tahun}', [RegionalController::class, 'destroyBiayaTersedia'])->name('biayaTersedia.destroy');
        Route::get('/rekap-biaya-kesehatan/export', [RegionalController::class, 'export'])->name('biayakesehatan.export');
    });

    // BPJS
    Route::prefix('bpjs')->name('bpjs.')->group(function () {
        Route::get('/', [BpjsController::class, 'index'])->name('index');
        Route::post('/', [BpjsController::class, 'store'])->name('store');
        Route::put('/{tahun}/{bulan_id}', [BpjsController::class, 'update'])->name('update');
        Route::delete('/{tahun}/{bulan_id}', [BpjsController::class, 'destroy'])->name('destroy');
        Route::put('/{tahun}/{bulan_id}/validate', [BpjsController::class, 'validateRekap'])->name('validate');
        Route::get('/bpjs/export', [BpjsController::class, 'export'])->name('bpjs.export');
    });

    // Kapitasi
    Route::prefix('kapitasi')->name('kapitasi.')->group(function () {
        Route::put('/saldo-awal/{tahun}', [KapitasiController::class, 'updateSaldoAwal'])->name('updateSaldoAwal');
        Route::get('/', [KapitasiController::class, 'index'])->name('index');
        Route::post('/', [KapitasiController::class, 'store'])->name('store');
        Route::put('/{tahun}/{bulan_id}', [KapitasiController::class, 'update'])->name('update');
        Route::delete('/{tahun}/{bulan_id}', [KapitasiController::class, 'destroy'])->name('destroy');
        Route::put('/{tahun}/{bulan_id}/validate', [KapitasiController::class, 'validateRekap'])->name('validate');
        Route::get('/kapitasi/export', [KapitasiController::class, 'export'])->name('kapitasi.export');
    });
});

// route admin obat
Route::prefix('admin/obat')->name('admin.obat.')->middleware('admin')->group(function () {
    Route::get('/', [AdminObatController::class, 'index'])->name('index');
    Route::get('/dashboard', [AdminObatController::class, 'dashboard'])->name('dashboard');
    Route::get('/create', [AdminObatController::class, 'create'])->name('create');
    Route::post('/', [AdminObatController::class, 'store'])->name('store');
    Route::get('/{obat}', [AdminObatController::class, 'show'])->name('show');
    Route::get('/{obat}/edit', [AdminObatController::class, 'edit'])->name('edit');
    Route::put('/{obat}', [AdminObatController::class, 'update'])->name('update');
    Route::delete('/{obat}', [AdminObatController::class, 'destroy'])->name('destroy');

    // Rekapitulasi
    Route::post('/rekapitulasi-obat/input-harian', [RekapitulasiObatController::class, 'storeOrUpdate'])->name('rekapitulasi-obat.input-harian');
    Route::get('/rekapitulasi/bulanan', [AdminObatController::class, 'rekapitulasi'])->name('rekapitulasi');
    Route::get('/obat/export', [RekapitulasiExportController::class, 'export'])->name('export');
    Route::get('/{obat}/rekapitulasi', [ObatController::class, 'showRekapitulasi'])->name('rekapitulasi.detail');

    // Penerimaan Obat
    Route::post('/obat/penerimaan/store', [PenerimaanObatController::class, 'store'])->name('penerimaan.store');

    // Analisis Obat
    Route::get('/obat/analisis-obat', [AnalisisObatController::class, 'index'])->name('analisis.obat');
    Route::get('/obat/analisis-obat/export', [AnalisisObatController::class, 'export'])->name('analisis.obat.export');

    // Validasi Rekapitulasi
    Route::post('/rekapitulasi-obat/validasi-global', [AdminRekapitulasiObatController::class, 'validasiGlobal'])->name('rekapitulasi-obat.validasi-global');
    Route::post('/rekapitulasi-obat/batalkan-validasi-global', [AdminRekapitulasiObatController::class, 'batalkanValidasiGlobal'])->name('rekapitulasi-obat.batalkan-validasi-global');

});
