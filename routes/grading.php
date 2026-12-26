<?php

use App\Http\Controllers\Grading\AssessmentController;
use App\Http\Controllers\Grading\ChildController;
use App\Http\Controllers\Grading\DeliberationController;
use App\Http\Controllers\Grading\DocumentController;
use App\Http\Controllers\Grading\RecordController;
use App\Http\Controllers\Grading\ValidationController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:grades.enter')->controller(AssessmentController::class)->group(function () {
    Route::get('notes', 'index')->name('assessments.index');
    Route::post('notes', 'store')->name('assessments.store');
    Route::get('notes/{assessment}', 'show')->name('assessments.show');
    Route::delete('notes/{assessment}', 'destroy')->name('assessments.destroy');
    Route::post('notes/{assessment}/saisie', 'saveGrades')->name('grades.store');
    Route::post('notes/{assessment}/envoyer', 'submit')->name('assessments.submit');
});

Route::middleware('can:grades.validate')->controller(ValidationController::class)->group(function () {
    Route::get('validation', 'index')->name('validation.index');
    Route::get('validation/{assessment}', 'show')->name('validation.show');
    Route::post('validation/{assessment}/valider', 'approve')->name('assessments.validate');
    Route::post('validation/{assessment}/renvoyer', 'sendBack')->name('assessments.return');
    Route::post('validation/{assessment}/publier', 'publish')->name('assessments.publish');
    Route::post('validation/{assessment}/corriger', 'correct')->name('grades.correct');
});

Route::middleware('can:grades.deliberate')->controller(DeliberationController::class)->group(function () {
    Route::get('deliberations', 'index')->name('deliberations.index');
    Route::get('deliberations/{group}/{semester}', 'show')->name('deliberations.show');
    Route::post('deliberations/{group}/{semester}', 'close')->name('deliberations.close');
    Route::post('resultats/{result}/corriger', 'revise')->name('deliberations.revise');
    Route::get('proces-verbaux/{deliberation}', 'minutes')->name('deliberations.minutes');
});

Route::middleware('can:record.own')->controller(RecordController::class)->group(function () {
    Route::get('mes-notes', 'grades')->name('record.grades');
    Route::get('mes-absences', 'absences')->name('record.absences');
    Route::get('mes-frais', 'fees')->name('record.fees');
    Route::get('mes-documents', 'documents')->name('record.documents');
    Route::post('mes-documents/certificat', 'certificate')->middleware('throttle:6,1')->name('record.certificate');
    Route::post('mes-documents/acces-parent', 'access')->name('record.access');
});

Route::middleware('can:record.child')->controller(ChildController::class)->group(function () {
    Route::get('enfants', 'index')->name('children.index');
    Route::get('enfants/{student}', 'show')->name('children.show');
});

// Students, allowed parents and staff: the controller checks who asks for this very document.
Route::get('documents/{document}', [DocumentController::class, 'download'])->name('record.download');

Route::middleware('can:documents.issue')->controller(DocumentController::class)->group(function () {
    Route::get('documents/etudiant/{student}', 'show')->name('documents.show');
    Route::post('documents', 'issue')->name('documents.issue');
    Route::post('documents/{document}/annuler', 'revoke')->name('documents.revoke');
});
