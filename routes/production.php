<?php

use App\Http\Controllers\ForecastCustomerController;
use App\Http\Controllers\SuratPerintahKerjaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Production Routes
|--------------------------------------------------------------------------
|
| Routes for managing production operations, forecast
| customer data, and SPK (Surat Perintah Kerja).
|
| RECOMMENDED PERMISSIONS:
| - production.view
| - production.manage-spk
|
| RECOMMENDED ROLES: admin, super-admin, production, operations, manager
|
*/

Route::middleware('auth')->group(function () {
    // Forecast Customer Master
    Route::get('/forecastcustomermaster', [ForecastCustomerController::class, 'index'])->name('fc.index');
    Route::post('/add/forecastmaster', [ForecastCustomerController::class, 'addnewmaster'])->name('addnewforecastmaster');

    // SPK Management
    Route::get('/spk', [SuratPerintahKerjaController::class, 'index'])->name('spk.index');
    Route::get('/spk/create', [SuratPerintahKerjaController::class, 'createpage'])->name('spk.create');
    Route::post('/spk/input', [SuratPerintahKerjaController::class, 'inputprocess'])->name('spk.input');
    Route::get('/spk/{id}', [SuratPerintahKerjaController::class, 'detail'])->name('spk.detail');
    Route::put('/spk/{id}', [SuratPerintahKerjaController::class, 'update'])->name('spk.update');
    Route::delete('/spk/{id}', [SuratPerintahKerjaController::class, 'destroy'])->name('spk.delete');
    Route::get('/spk/report/monthly', [SuratPerintahKerjaController::class, 'monthlyreport'])->name('spk.monthlyreport');
    Route::put('/spk/save-autograph/{id}', [SuratPerintahKerjaController::class, 'saveAutograph'])->name('spk.save.autograph');
    Route::put('/spk/ask-a-revision/{id}', [SuratPerintahKerjaController::class, 'revision'])->name('spk.revision');
    Route::put('/spk/finish/{id}', [SuratPerintahKerjaController::class, 'finish'])->name('spk.finish');
    Route::get('/spk/{id}/reject', [SuratPerintahKerjaController::class, 'reject'])->name('spk.reject');
});
