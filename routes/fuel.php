<?php

use App\Http\Controllers\BaselineController;
use App\Http\Controllers\BunkerReconciliationController;
use App\Http\Controllers\FuelDashboardController;
use App\Http\Controllers\VoyageReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Fuel Dashboard routes
|--------------------------------------------------------------------------
| Salin isi file ini ke routes/web.php, ATAU di RouteServiceProvider /
| bootstrap/app.php arahkan ke file ini, mis:
|   Route::middleware('web')->group(base_path('routes/fuel.php'));
|
| Tambahkan middleware 'auth' bila dashboard harus login.
*/

Route::prefix('fuel')->name('fuel.')->middleware('auth')->group(function () {
    Route::get('/', [FuelDashboardController::class, 'index'])->name('index');
    Route::post('/upload', [FuelDashboardController::class, 'upload'])
        ->middleware('throttle:20,1') // batasi upload: 20/menit
        ->name('upload');

    Route::get('/{voyage}', [FuelDashboardController::class, 'show'])->name('show');
    Route::post('/{voyage}/estimate', [FuelDashboardController::class, 'estimate'])
        ->middleware('throttle:120,1')
        ->name('estimate');

    // Laporan voyage: halaman cetak (PDF via browser) + export Excel.
    Route::get('/{voyage}/laporan', [VoyageReportController::class, 'show'])->name('report');
    Route::get('/{voyage}/export', [VoyageReportController::class, 'excel'])
        ->middleware('throttle:20,1')
        ->name('export');

    // Rekonsiliasi bunker (sounding tangki + bunker masuk) per voyage.
    Route::post('/{voyage}/bunker', [BunkerReconciliationController::class, 'store'])->name('bunker');

    Route::post('/vessel/{vessel}/assumptions', [FuelDashboardController::class, 'saveAssumptions'])
        ->name('assumptions');

    // Fit ulang baseline propeller-law kapal dari UI (non-teknis).
    Route::post('/vessel/{vessel}/fit-baseline', [BaselineController::class, 'fit'])
        ->middleware('throttle:6,1')
        ->name('baseline.fit');
});
