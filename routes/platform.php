<?php

use App\Http\Controllers\Platform\SchoolController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'two-factor', 'can:platform.view'])->prefix('plateforme')->name('platform.')->group(function () {
    Route::get('ecoles', [SchoolController::class, 'index'])->name('schools.index');
    Route::get('ecoles/{school}', [SchoolController::class, 'show'])->name('schools.show');

    Route::middleware('can:platform.manage')->group(function () {
        Route::post('ecoles', [SchoolController::class, 'store'])->name('schools.store');
        Route::put('ecoles/{school}', [SchoolController::class, 'update'])->name('schools.update');
        Route::post('ecoles/{school}/validation', [SchoolController::class, 'verify'])->name('schools.verify');
        Route::post('ecoles/{school}/factures/{invoice}/reglement', [SchoolController::class, 'settle'])->whereNumber('invoice')->name('invoices.settle');
    });
});
