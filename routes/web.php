<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::get('espace', DashboardController::class)->middleware(['auth', 'two-factor'])->name('dashboard');

Route::middleware(['auth', 'two-factor'])->group(function () {
    Route::get('profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profil', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'two-factor', 'school'])->prefix('espace')->group(__DIR__.'/billing.php');

// Everything a school does. The order matters: the school is known, then its data is read.
Route::middleware(['auth', 'two-factor', 'school', 'subscription'])->prefix('espace')->group(function () {
    foreach (['schooling', 'grading', 'finance', 'communication'] as $module) {
        if (is_file($file = __DIR__."/$module.php")) {
            require $file;
        }
    }
});

foreach (['platform', 'public'] as $module) {
    if (is_file($file = __DIR__."/$module.php")) {
        require $file;
    }
}
