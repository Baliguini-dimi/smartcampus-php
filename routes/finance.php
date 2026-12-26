<?php

use App\Http\Controllers\Finance\ArrearsController;
use App\Http\Controllers\Finance\CancellationController;
use App\Http\Controllers\Finance\CashController;
use App\Http\Controllers\Finance\ExportController;
use App\Http\Controllers\Finance\PaymentController;
use App\Http\Controllers\Finance\ReminderController;
use Illuminate\Support\Facades\Route;

// Included by routes/web.php: /espace, signed in, inside a school.

Route::middleware('can:finance.view')->group(function () {
    Route::get('paiements', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('paiements/export', ExportController::class)->middleware('throttle:10,1')->name('payments.export');
    Route::get('paiements/inscriptions/{enrolment}', [PaymentController::class, 'account'])->name('payments.account');
    Route::get('paiements/{payment}', [PaymentController::class, 'show'])->whereNumber('payment')->name('payments.show');
    Route::get('paiements/{payment}/recu', [PaymentController::class, 'receipt'])->whereNumber('payment')->name('payments.receipt');
    Route::get('impayes', ArrearsController::class)->name('arrears.index');
    Route::get('caisse', [CashController::class, 'index'])->name('cash.index');
});

Route::middleware('can:finance.collect')->group(function () {
    Route::get('paiements/nouveau', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('paiements', [PaymentController::class, 'store'])->name('payments.store');
    Route::post('paiements/{payment}/annulation', [CancellationController::class, 'store'])->whereNumber('payment')->name('payments.cancel');
    Route::post('caisse/ouverture', [CashController::class, 'open'])->name('cash.open');
    Route::post('caisse/cloture', [CashController::class, 'close'])->name('cash.close');
    Route::post('relances', [ReminderController::class, 'store'])->middleware('throttle:30,1')->name('reminders.store');
    Route::get('relances/{reminder}', [ReminderController::class, 'show'])->name('reminders.show');
});

Route::post('paiements/{payment}/decision', [CancellationController::class, 'decide'])
    ->middleware('can:finance.approve')->whereNumber('payment')->name('payments.confirm');
