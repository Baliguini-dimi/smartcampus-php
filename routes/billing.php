<?php

use App\Http\Controllers\Billing\SimulationController;
use App\Http\Controllers\Billing\SubscriptionController;
use Illuminate\Support\Facades\Route;

// Loaded without the "subscription" middleware: a school whose access has ended must be able to pay.
Route::controller(SubscriptionController::class)->middleware('can:billing.manage')->prefix('abonnement')->name('billing.')->group(function () {
    // One counter per action, otherwise trying to pay would block the way back from the payment page.
    Route::get('/', 'index')->name('index');
    Route::get('retour', 'return')->middleware('throttle:20,1,billing-return')->name('return');
    Route::post('factures', 'issue')->middleware('throttle:10,1,billing-issue')->name('issue');
    Route::get('factures/{invoice}', 'document')->name('document');
    Route::post('factures/{invoice}/payer', 'pay')->middleware('throttle:10,1,billing-pay')->name('pay');
    Route::post('factures/{invoice}/verifier', 'check')->middleware('throttle:10,1,billing-check')->name('check');
    Route::post('factures/{invoice}/annuler', 'cancel')->name('cancel');
    Route::get('simulation/{payment:reference}', [SimulationController::class, 'show'])->name('simulation');
    Route::post('simulation/{payment:reference}', [SimulationController::class, 'play'])->middleware('throttle:20,1,billing-simulate')->name('simulate');
});
