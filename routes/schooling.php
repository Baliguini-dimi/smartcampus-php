<?php

use App\Http\Controllers\Schooling\AbsenceController;
use App\Http\Controllers\Schooling\AcademicYearController;
use App\Http\Controllers\Schooling\ActivityController;
use App\Http\Controllers\Schooling\ApplicationController;
use App\Http\Controllers\Schooling\AttendanceController;
use App\Http\Controllers\Schooling\CourseController;
use App\Http\Controllers\Schooling\CurriculumController;
use App\Http\Controllers\Schooling\GuardianAccessController;
use App\Http\Controllers\Schooling\ProgramController;
use App\Http\Controllers\Schooling\SchoolController;
use App\Http\Controllers\Schooling\StudentAccountController;
use App\Http\Controllers\Schooling\StudentController;
use App\Http\Controllers\Schooling\StudentFileController;
use App\Http\Controllers\Schooling\StudentImportController;
use App\Http\Controllers\Schooling\TeamController;
use App\Http\Controllers\Schooling\TimetableController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:curriculum.manage')->group(function () {
    Route::get('annees', [AcademicYearController::class, 'index'])->name('years.index');
    Route::post('annees', [AcademicYearController::class, 'store'])->name('years.store');
    Route::get('annees/{year}', [AcademicYearController::class, 'show'])->name('years.show');
    Route::post('annees/{year}/courante', [AcademicYearController::class, 'current'])->name('years.current');
    Route::post('annees/{year}/cloture', [AcademicYearController::class, 'close'])->name('years.close');
    Route::put('semestres/{semester}', [AcademicYearController::class, 'semester'])->name('semesters.update');
    Route::post('annees/{year}/groupes', [AcademicYearController::class, 'storeGroup'])->name('groups.store');
    Route::put('groupes/{group}', [AcademicYearController::class, 'updateGroup'])->name('groups.update');

    Route::get('filieres/creer', [ProgramController::class, 'create'])->name('programs.create');
    Route::post('filieres', [ProgramController::class, 'store'])->name('programs.store');
    Route::get('filieres/{program}/modifier', [ProgramController::class, 'edit'])->name('programs.edit');
    Route::put('filieres/{program}', [ProgramController::class, 'update'])->name('programs.update');
    Route::post('filieres/{program}/niveaux', [CurriculumController::class, 'storeLevel'])->name('levels.store');
    Route::put('niveaux/{level}', [CurriculumController::class, 'updateLevel'])->name('levels.update');
    Route::post('niveaux/{level}/ue', [CurriculumController::class, 'storeUnit'])->name('units.store');
    Route::put('ue/{unit}', [CurriculumController::class, 'updateUnit'])->name('units.update');
    Route::post('ue/{unit}/matieres', [CurriculumController::class, 'storeSubject'])->name('subjects.store');
    Route::put('matieres/{subject}', [CurriculumController::class, 'updateSubject'])->name('subjects.update');
    Route::post('cours', [CourseController::class, 'store'])->name('courses.store');
});

Route::middleware('can:curriculum.view')->group(function () {
    Route::get('filieres', [ProgramController::class, 'index'])->name('programs.index');
    Route::get('filieres/{program}', [ProgramController::class, 'show'])->name('programs.show');
    Route::get('niveaux/{level}', [CurriculumController::class, 'show'])->name('levels.show');
});

// Files and money of the whole school at once: the direction only.
Route::middleware(['can:school.manage', 'can:students.manage'])->group(function () {
    Route::get('etudiants/importer', [StudentImportController::class, 'show'])->name('students.import');
    Route::get('etudiants/importer/modele', [StudentImportController::class, 'template'])->name('students.import.template');
    Route::post('etudiants/importer', [StudentImportController::class, 'check'])->middleware('throttle:20,1')->name('students.import.check');
    Route::post('etudiants/importer/confirmer', [StudentImportController::class, 'store'])->middleware('throttle:20,1')->name('students.import.store');
});

Route::middleware('can:students.manage')->group(function () {
    Route::get('etudiants/inscrire', [StudentController::class, 'create'])->name('students.create');
    Route::post('etudiants', [StudentController::class, 'store'])->name('students.store');
    Route::get('etudiants/{student}/modifier', [StudentController::class, 'edit'])->name('students.edit');
    Route::put('etudiants/{student}', [StudentController::class, 'update'])->name('students.update');
    Route::get('etudiants/{student}/export', [StudentController::class, 'export'])->name('students.export');
    Route::post('etudiants/{student}/inscriptions', [StudentController::class, 'enrol'])->name('enrolments.store');
    Route::get('inscriptions/{enrolment}', [StudentController::class, 'editEnrolment'])->name('enrolments.edit');
    Route::put('inscriptions/{enrolment}', [StudentController::class, 'updateEnrolment'])->name('enrolments.update');
    Route::post('etudiants/{student}/pieces', [StudentFileController::class, 'store'])->name('files.store');
    Route::get('pieces/{file}', [StudentFileController::class, 'download'])->name('files.download');
    Route::post('etudiants/{student}/compte', [StudentAccountController::class, 'store'])->name('accounts.store');
    Route::post('etudiants/{student}/parents', [StudentAccountController::class, 'storeGuardian'])->name('guardians.store');
    Route::put('rattachements/{guardian}', [StudentAccountController::class, 'access'])->name('guardians.update');

    Route::get('preinscriptions', [ApplicationController::class, 'index'])->name('applications.index');
    Route::put('preinscriptions/{application}', [ApplicationController::class, 'update'])->name('applications.update');
});

Route::middleware('can:students.view')->group(function () {
    Route::get('etudiants', [StudentController::class, 'index'])->name('students.index');
    Route::get('etudiants/{student}', [StudentController::class, 'show'])->name('students.show');
});

// An adult student opens or closes the access of his parents.
Route::middleware('can:record.own')->group(function () {
    Route::get('mes-parents', [GuardianAccessController::class, 'index'])->name('guardians.index');
    Route::put('mes-parents/{guardian}', [GuardianAccessController::class, 'update'])->name('guardians.toggle');
});

Route::get('emploi-du-temps', [TimetableController::class, 'index'])->name('timetable.index');
Route::middleware('can:timetable.manage')->group(function () {
    Route::get('emploi-du-temps/creer', [TimetableController::class, 'create'])->name('timetable.create');
    Route::post('emploi-du-temps', [TimetableController::class, 'store'])->name('timetable.store');
    Route::post('emploi-du-temps/changement', [TimetableController::class, 'change'])->name('timetable.change');
    Route::delete('emploi-du-temps/{slot}', [TimetableController::class, 'destroy'])->name('timetable.destroy');
    Route::post('salles', [TimetableController::class, 'storeRoom'])->name('rooms.store');
});

Route::middleware('can:attendance.take')->group(function () {
    Route::get('appel', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('appel/{course}', [AttendanceController::class, 'show'])->name('attendance.show');
    Route::post('appel', [AttendanceController::class, 'store'])->name('attendance.store');
});

Route::get('absences', [AbsenceController::class, 'index'])->middleware('can:attendance.view')->name('absences.index');
Route::post('absences/{absence}/justification', [AbsenceController::class, 'justify'])->middleware('can:attendance.justify')->name('absences.justify');

Route::middleware('can:team.manage')->group(function () {
    Route::get('equipe', [TeamController::class, 'index'])->name('team.index');
    Route::get('equipe/creer', [TeamController::class, 'create'])->name('team.create');
    Route::post('equipe', [TeamController::class, 'store'])->name('team.store');
    Route::get('equipe/{member}', [TeamController::class, 'edit'])->whereNumber('member')->name('team.edit');
    Route::put('equipe/{member}', [TeamController::class, 'update'])->whereNumber('member')->name('team.update');
    Route::post('equipe/{member}/blocage', [TeamController::class, 'block'])->whereNumber('member')->name('team.block');
    Route::post('equipe/{member}/mot-de-passe', [TeamController::class, 'password'])->whereNumber('member')->name('team.password');
});

Route::middleware('can:school.manage')->group(function () {
    Route::get('reglages', [SchoolController::class, 'edit'])->name('school.edit');
    Route::put('reglages', [SchoolController::class, 'update'])->name('school.update');
    Route::put('reglages/calcul', [SchoolController::class, 'rules'])->name('school.rules');
});

Route::get('journal', ActivityController::class)->middleware('can:activity.view')->name('activity.index');
