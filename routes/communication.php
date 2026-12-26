<?php

use App\Http\Controllers\Communication\AnnouncementController;
use App\Http\Controllers\Communication\ThreadController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:announcements.publish')->group(function () {
    Route::get('annonces/creer', [AnnouncementController::class, 'create'])->name('announcements.create');
    Route::post('annonces', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::delete('annonces/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
});

Route::get('annonces', [AnnouncementController::class, 'index'])->name('announcements.index');

Route::get('messages', [ThreadController::class, 'index'])->name('threads.index');
Route::get('messages/nouveau', [ThreadController::class, 'create'])->name('threads.create');
Route::post('messages', [ThreadController::class, 'store'])->middleware('throttle:20,1')->name('threads.store');
Route::get('messages/{thread}', [ThreadController::class, 'show'])->name('threads.show');
Route::post('messages/{thread}', [ThreadController::class, 'reply'])->middleware('throttle:30,1')->name('threads.reply');
