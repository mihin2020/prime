<?php

use App\Modules\Programmes\Http\Controllers\Admin\CohortController as AdminCohortController;
use App\Modules\Programmes\Http\Controllers\Admin\EnrollmentController as AdminEnrollmentController;
use App\Modules\Programmes\Http\Controllers\Admin\ProgrammeController as AdminProgrammeController;
use App\Modules\Programmes\Http\Controllers\Admin\SessionController as AdminSessionController;
use App\Modules\Programmes\Http\Controllers\Apprenant\LearnerController;
use App\Modules\Programmes\Http\Controllers\Formateur\InstructorCohortController;
use App\Modules\Programmes\Http\Controllers\Public\AgendaController;
use App\Modules\Programmes\Http\Controllers\Public\CalendarController;
use App\Modules\Programmes\Http\Controllers\Public\ProgrammeController;
use App\Modules\Programmes\Http\Controllers\Public\RegistrationLinkController;
use Illuminate\Support\Facades\Route;

/*
| Routes du module Programmes (déjà enveloppées par `web` + `module:programmes`).
*/

// ---- Site public (COH-14, §5.1) -------------------------------------------
Route::get('/certificats', [ProgrammeController::class, 'index'])->name('programmes.index');
Route::get('/certificats/{programme:slug}', [ProgrammeController::class, 'show'])->name('programmes.show');
Route::get('/certificats/{programme:slug}/qr/{cohort}.{format}', [RegistrationLinkController::class, 'qr'])
    ->whereIn('format', ['png', 'svg'])->scopeBindings()->name('programmes.qr');
Route::get('/certificats/{programme:slug}/calendrier/{cohort}.ics', [CalendarController::class, 'cohort'])
    ->scopeBindings()->name('programmes.cohort.ics');
Route::get('/seances/{session}.ics', [CalendarController::class, 'session'])->name('programmes.session.ics');
Route::get('/i/{code}', [RegistrationLinkController::class, 'short'])
    ->where('code', '[A-Za-z0-9\-]+')->middleware('throttle:60,1')->name('programmes.short');
Route::get('/agenda', AgendaController::class)->name('agenda');

Route::middleware(['auth', 'verified'])->group(function () {
    // ---- Administration (COH-01 à COH-10) ----------------------------------
    Route::prefix('admin/programmes')->name('admin.programmes.')->middleware('role:super-admin|staff')->group(function () {
        Route::middleware('can:programmes.programme.view')->group(function () {
            Route::get('/', [AdminProgrammeController::class, 'index'])->name('index');
            Route::get('/cohortes/{cohort}', [AdminCohortController::class, 'show'])->name('cohorts.show');
        });

        Route::middleware('can:programmes.programme.manage')->group(function () {
            Route::get('/nouveau', [AdminProgrammeController::class, 'create'])->name('create');
            Route::post('/', [AdminProgrammeController::class, 'store'])->name('store');
            Route::get('/{programme}/modifier', [AdminProgrammeController::class, 'edit'])->name('edit');
            Route::put('/{programme}', [AdminProgrammeController::class, 'update'])->name('update');
            Route::delete('/{programme}', [AdminProgrammeController::class, 'destroy'])->name('destroy');
            Route::post('/{programme}/restaurer', [AdminProgrammeController::class, 'restore'])->withTrashed()->name('restore');

            Route::get('/{programme}/cohortes/nouvelle', [AdminCohortController::class, 'create'])->name('cohorts.create');
            Route::post('/{programme}/cohortes', [AdminCohortController::class, 'store'])->name('cohorts.store');
            Route::put('/cohortes/{cohort}', [AdminCohortController::class, 'update'])->name('cohorts.update');
            Route::delete('/cohortes/{cohort}', [AdminCohortController::class, 'destroy'])->name('cohorts.destroy');
            Route::post('/cohortes/{cohort}/restaurer', [AdminCohortController::class, 'restore'])->withTrashed()->name('cohorts.restore');
            Route::post('/cohortes/{cohort}/seances', [AdminCohortController::class, 'generate'])->name('cohorts.generate');

            Route::put('/seances/{session}', [AdminSessionController::class, 'update'])->name('sessions.update');
            Route::post('/seances/{session}/report', [AdminSessionController::class, 'reschedule'])->name('sessions.reschedule');
            Route::put('/seances/{session}/presence', [AdminSessionController::class, 'attendance'])->name('sessions.attendance');

            Route::post('/cohortes/{cohort}/inscrits', [AdminEnrollmentController::class, 'store'])->name('enrollments.store');
            Route::put('/inscriptions/{enrollment}', [AdminEnrollmentController::class, 'update'])->name('enrollments.update');
            Route::delete('/inscriptions/{enrollment}', [AdminEnrollmentController::class, 'destroy'])->name('enrollments.destroy');
        });
    });

    // ---- Espace formateur (COH-13) -----------------------------------------
    Route::prefix('formateur/cohortes')->name('formateur.cohorts.')->middleware('role:instructor')->group(function () {
        Route::get('/', [InstructorCohortController::class, 'index'])->name('index');
        Route::get('/{cohort}', [InstructorCohortController::class, 'show'])->name('show');
        Route::put('/seances/{session}/presence', [InstructorCohortController::class, 'attendance'])->name('attendance');
    });

    // ---- Espace apprenant --------------------------------------------------
    Route::get('/apprenant/formations', [LearnerController::class, 'formations'])->name('apprenant.formations');
    Route::get('/apprenant/seances', [LearnerController::class, 'sessions'])->name('apprenant.sessions');
    Route::get('/apprenant/seances/{session}/rejoindre', [LearnerController::class, 'join'])->name('apprenant.sessions.join');
});
