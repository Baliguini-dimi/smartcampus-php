<?php

use App\Http\Controllers\Public\ApplicationController;
use App\Http\Controllers\Public\SignupController;
use App\Http\Controllers\Public\SiteController;
use App\Http\Controllers\Public\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('verifier/{code}', VerificationController::class)->middleware('throttle:verification')->name('verify.document');

Route::middleware('guest')->prefix('ouvrir-une-ecole')->group(function () {
    Route::get('/', [SignupController::class, 'create'])->name('signup.create');
    Route::post('/', [SignupController::class, 'store'])->middleware('throttle:signups')->name('signup.store');
    Route::get('{token}', [SignupController::class, 'confirm'])->middleware('throttle:verification')->name('signup.confirm');
    Route::post('{token}', [SignupController::class, 'open'])->middleware('throttle:verification')->name('signup.open');
});

Route::middleware('school:address')->prefix('ecole/{school}')->group(function () {
    Route::get('/', [SiteController::class, 'show'])->name('public.school');
    Route::post('preinscription', [ApplicationController::class, 'store'])->middleware('throttle:applications')->name('public.apply');
});
