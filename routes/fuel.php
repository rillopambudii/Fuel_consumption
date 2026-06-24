<?php

use App\Http\Controllers\FuelDashboardController;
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

    Route::post('/vessel/{vessel}/assumptions', [FuelDashboardController::class, 'saveAssumptions'])
        ->name('assumptions');
});
