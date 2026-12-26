<?php

use App\Http\Controllers\Public\ApplicationController;
use App\Http\Controllers\Public\SiteController;
use App\Http\Controllers\Public\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('verifier/{code}', VerificationController::class)->middleware('throttle:verification')->name('verify.document');

Route::middleware('school:address')->prefix('ecole/{school}')->group(function () {
    Route::get('/', [SiteController::class, 'show'])->name('public.school');
    Route::post('preinscription', [ApplicationController::class, 'store'])->middleware('throttle:applications')->name('public.apply');
});
