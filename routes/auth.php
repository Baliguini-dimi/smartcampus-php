<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\TwoFactorController;
use Illuminate\Support\Facades\Route;

// Accounts are created by a school, never from outside.
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
    Route::post('demo/{role}', [AuthenticatedSessionController::class, 'demo'])->middleware('throttle:30,1')->name('demo.login');
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::put('password', [PasswordController::class, 'update'])->middleware('two-factor')->name('password.update');
    Route::get('two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::get('two-factor', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::middleware('throttle:two-factor')->group(function () {
        Route::post('two-factor/setup', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
        Route::post('two-factor', [TwoFactorController::class, 'verify'])->name('two-factor.verify');
        Route::delete('two-factor', [TwoFactorController::class, 'destroy'])->middleware('two-factor')->name('two-factor.destroy');
    });
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
