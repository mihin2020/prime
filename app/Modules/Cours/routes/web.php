<?php

use App\Modules\Cours\Http\Controllers\Admin\CourseAdminController;
use App\Modules\Cours\Http\Controllers\Apprenant\LearnController;
use App\Modules\Cours\Http\Controllers\Apprenant\LearnerAssessmentController;
use App\Modules\Cours\Http\Controllers\Formateur\CourseEditorController;
use App\Modules\Cours\Http\Controllers\Formateur\CurriculumController;
use App\Modules\Cours\Http\Controllers\Formateur\GradingController;
use App\Modules\Cours\Http\Controllers\Formateur\QuizEditorController;
use App\Modules\Cours\Http\Controllers\Public\CatalogueController;
use App\Modules\Cours\Http\Controllers\Public\CourseController;
use App\Modules\Cours\Http\Controllers\Public\EngagementController;
use Illuminate\Support\Facades\Route;

/*
| Routes du module Cours (déjà enveloppées par `web` + `module:cours`).
*/

// ---- Site public (§8.4 à §8.6) ---------------------------------------------
Route::get('/formations', [CatalogueController::class, 'index'])->name('cours.index');
Route::get('/catalogue', [CatalogueController::class, 'redirect'])->name('catalogue.index');
Route::get('/formations/packs/{bundle:slug}', [CourseController::class, 'bundle'])->name('cours.bundles.show');
Route::get('/formations/{course:slug}', [CourseController::class, 'show'])->name('cours.show');
Route::get('/formations/{course:slug}/apercu/{lesson}', [LearnController::class, 'preview'])->scopeBindings()->name('cours.preview');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/formations/{course}/commencer', [EngagementController::class, 'start'])->name('cours.start');
    Route::post('/formations/{course}/avis', [EngagementController::class, 'review'])->middleware('throttle:10,1')->name('cours.reviews.store');
    Route::post('/formations/{course}/souhaits', [EngagementController::class, 'wishlist'])->name('cours.wishlist.toggle');

    // ---- Espace apprenant (§8.7, §9.1 à 9.3) --------------------------------
    Route::prefix('apprenant')->name('apprenant.')->group(function () {
        Route::get('/cours', [LearnController::class, 'index'])->name('courses.index');
        Route::get('/quiz-et-devoirs', [LearnerAssessmentController::class, 'index'])->name('quiz');
        Route::get('/cours/{course}/apprendre/{lesson?}', [LearnController::class, 'learn'])->name('courses.learn');
        Route::post('/cours/{course}/lecons/{lesson}/terminer', [LearnController::class, 'complete'])->scopeBindings()->name('courses.lessons.complete');
        Route::get('/cours/{course}/lecons/{lesson}/rejoindre', [LearnController::class, 'join'])->scopeBindings()->name('courses.lessons.join');
        Route::put('/cours/{course}/lecons/{lesson}/note', [LearnController::class, 'note'])->scopeBindings()->name('courses.lessons.note');
        Route::get('/cours/{course}/lecons/{lesson}/fichier', [LearnController::class, 'file'])->scopeBindings()->middleware('signed')->name('courses.lessons.file');
        Route::post('/cours/{course}/lecons/{lesson}/quiz', [LearnerAssessmentController::class, 'startQuiz'])->scopeBindings()->name('courses.quiz.start');
        Route::post('/cours/tentatives/{attempt}', [LearnerAssessmentController::class, 'submitQuiz'])->name('courses.quiz.submit');
        Route::post('/cours/{course}/lecons/{lesson}/devoir', [LearnerAssessmentController::class, 'submitAssignment'])->scopeBindings()->middleware('throttle:20,1')->name('courses.assignments.submit');
    });

    // Fichier d'une remise : l'apprenant auteur, les formateurs du cours et l'équipe.
    Route::get('/cours/remises/{submission}/fichiers/{index}', [GradingController::class, 'file'])
        ->whereNumber('index')->middleware('signed')->name('cours.submissions.file');

    // ---- Espace formateur (et équipe) : création, curriculum, quiz, corrections -------
    Route::prefix('formateur')->name('formateur.')->middleware('role:instructor|super-admin|staff')->group(function () {
        Route::get('/cours', [CourseEditorController::class, 'index'])->name('courses.index');
        Route::get('/cours/nouveau', [CourseEditorController::class, 'create'])->name('courses.create');
        Route::post('/cours', [CourseEditorController::class, 'store'])->name('courses.store');
        Route::get('/cours/{course}/modifier', [CourseEditorController::class, 'edit'])->name('courses.edit');
        Route::put('/cours/{course}', [CourseEditorController::class, 'update'])->name('courses.update');
        Route::post('/cours/{course}/soumettre', [CourseEditorController::class, 'submit'])->name('courses.submit');
        Route::get('/cours/{course}/medias', [CourseEditorController::class, 'media'])->name('courses.media');
        Route::post('/cours/{course}/images', [CourseEditorController::class, 'image'])->middleware('throttle:60,1')->name('courses.images');
        Route::post('/cours/{course}/dupliquer', [CourseEditorController::class, 'duplicate'])->name('courses.duplicate');

        Route::get('/cours/{course}/curriculum', [CurriculumController::class, 'show'])->name('courses.curriculum');
        Route::put('/cours/{course}/ordre', [CurriculumController::class, 'reorder'])->name('courses.curriculum.reorder');
        Route::post('/cours/{course}/chapitres', [CurriculumController::class, 'storeChapter'])->name('courses.chapters.store');
        Route::put('/chapitres/{chapter}', [CurriculumController::class, 'updateChapter'])->name('courses.chapters.update');
        Route::delete('/chapitres/{chapter}', [CurriculumController::class, 'destroyChapter'])->name('courses.chapters.destroy');
        Route::post('/chapitres/{chapter}/deplacer', [CurriculumController::class, 'moveChapter'])->name('courses.chapters.move');
        Route::post('/chapitres/{chapter}/lecons', [CurriculumController::class, 'storeLesson'])->name('courses.lessons.store');
        Route::put('/lecons/{lesson}', [CurriculumController::class, 'updateLesson'])->name('courses.lessons.update');
        Route::delete('/lecons/{lesson}', [CurriculumController::class, 'destroyLesson'])->name('courses.lessons.destroy');
        Route::post('/lecons/{lesson}/dupliquer', [CurriculumController::class, 'duplicateLesson'])->name('courses.lessons.duplicate');
        Route::post('/lecons/{lesson}/deplacer', [CurriculumController::class, 'moveLesson'])->name('courses.lessons.move');

        Route::get('/cours/{course}/quiz/{lesson}', [QuizEditorController::class, 'edit'])->scopeBindings()->name('courses.quiz.edit');
        Route::put('/quiz/{quiz}', [QuizEditorController::class, 'settings'])->name('courses.quiz.settings');
        Route::put('/quiz/{quiz}/questions', [QuizEditorController::class, 'sync'])->name('courses.quiz.sync');
        Route::post('/cours/{course}/questions', [QuizEditorController::class, 'storeQuestion'])->name('courses.questions.store');
        Route::put('/questions/{question}', [QuizEditorController::class, 'updateQuestion'])->name('courses.questions.update');
        Route::delete('/questions/{question}', [QuizEditorController::class, 'destroyQuestion'])->name('courses.questions.destroy');

        Route::get('/devoirs', [GradingController::class, 'index'])->name('assignments.index');
        Route::put('/quiz/tentatives/{attempt}', [GradingController::class, 'reviewQuiz'])->name('quiz.review');
        // Alias de l'entrée de menu existante « Devoirs à corriger » (formateur.grading.index).
        Route::get('/corrections', fn () => redirect()->route('formateur.assignments.index'))->name('grading.index');
        Route::put('/devoirs/remises/{submission}', [GradingController::class, 'grade'])->name('assignments.grade');
    });

    // ---- Administration (§8, LMS-CRS-01 à 03, LMS-REV-02) -------------------
    Route::prefix('admin/cours')->name('admin.courses.')->middleware('role:super-admin|staff')->group(function () {
        Route::get('/', [CourseAdminController::class, 'index'])->middleware('can:lms.course.view')->name('index');
        Route::get('/{course}/inscriptions', [CourseAdminController::class, 'enrollments'])->middleware('can:lms.course.view')->withTrashed()->name('enrollments');

        Route::middleware('can:lms.course.publish')->group(function () {
            Route::post('/{course}/approuver', [CourseAdminController::class, 'approve'])->name('approve');
            Route::post('/{course}/refuser', [CourseAdminController::class, 'reject'])->name('reject');
        });

        Route::middleware('can:lms.course.manage')->group(function () {
            Route::post('/{course}/statut', [CourseAdminController::class, 'status'])->name('status');
            Route::delete('/{course}', [CourseAdminController::class, 'destroy'])->name('destroy');
            Route::post('/{course}/restaurer', [CourseAdminController::class, 'restore'])->withTrashed()->name('restore');
            Route::delete('/{course}/definitif', [CourseAdminController::class, 'forceDelete'])->withTrashed()->name('force-delete');
            Route::post('/{course}/inscriptions', [CourseAdminController::class, 'enroll'])->name('enroll');
            Route::delete('/inscriptions/{enrollment}', [CourseAdminController::class, 'unenroll'])->name('unenroll');
            Route::post('/categories', [CourseAdminController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [CourseAdminController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/categories/{category}', [CourseAdminController::class, 'destroyCategory'])->name('categories.destroy');
            Route::post('/packs', [CourseAdminController::class, 'storeBundle'])->name('bundles.store');
            Route::put('/packs/{bundle}', [CourseAdminController::class, 'updateBundle'])->name('bundles.update');
            Route::delete('/packs/{bundle}', [CourseAdminController::class, 'destroyBundle'])->name('bundles.destroy');
        });

        Route::put('/avis/{review}', [CourseAdminController::class, 'moderate'])->middleware('can:lms.review.moderate')->name('reviews.moderate');
    });
});
