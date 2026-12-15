<?php

use App\Modules\Metier\Http\Controllers\Admin\CharterController;
use App\Modules\Metier\Http\Controllers\Admin\CoachingController;
use App\Modules\Metier\Http\Controllers\Admin\DiagnosticController;
use App\Modules\Metier\Http\Controllers\Admin\HubController;
use App\Modules\Metier\Http\Controllers\Admin\MysteryController;
use App\Modules\Metier\Http\Controllers\Admin\OnsiteController;
use App\Modules\Metier\Http\Controllers\Admin\SurveyController;
use App\Modules\Metier\Http\Controllers\Admin\VisitFieldController;
use App\Modules\Metier\Http\Controllers\Formateur\InstructorCoachingController;
use App\Modules\Metier\Http\Controllers\Organisation\PrestationsController;
use App\Modules\Metier\Http\Controllers\Public\CharterPublicController;
use App\Modules\Metier\Http\Controllers\Public\CoacheeController;
use App\Modules\Metier\Http\Controllers\Public\EvaluationController;
use App\Modules\Metier\Http\Controllers\Public\SurveyPublicController;
use App\Modules\Organisation\Services\OrganizationContext;
use Illuminate\Support\Facades\Route;

/*
| Routes du module Services métier (déjà enveloppées par `web` + `module:metier`).
*/

// ---- Liens signés publics (aucun compte) ---------------------------------------------------------
Route::middleware(['signed', 'throttle:30,1'])->prefix('metier')->group(function () {
    Route::get('/evaluation/{evaluator}', [EvaluationController::class, 'show'])->name('metier.evaluation.show');
    Route::post('/evaluation/{evaluator}', [EvaluationController::class, 'store'])->name('metier.evaluation.store');
    Route::get('/charte/{distribution}', [CharterPublicController::class, 'show'])->name('metier.charter.show');
    Route::post('/charte/{distribution}', [CharterPublicController::class, 'acknowledge'])->name('metier.charter.acknowledge');
    Route::get('/enquete/{invitation}', [SurveyPublicController::class, 'show'])->name('metier.survey.show');
    Route::post('/enquete/{invitation}', [SurveyPublicController::class, 'store'])->name('metier.survey.store');
});

Route::middleware(['auth', 'verified', 'role:instructor'])->get('/formateur/coaching', [InstructorCoachingController::class, 'index'])->name('formateur.coaching.index');

Route::middleware(['auth', 'verified'])->group(function () {
    // Coachée : ses notes privées et son plan d'action.
    Route::get('/mon-coaching', [CoacheeController::class, 'index'])->name('metier.coachee.index');
    Route::put('/mon-coaching/seances/{session}', [CoacheeController::class, 'update'])->name('metier.coachee.update');

    // Saisie mobile et photos d'une visite mystère (évaluateur ou gestionnaire).
    Route::middleware('role:super-admin|staff')->prefix('metier')->group(function () {
        Route::get('/visites/{visit}', [VisitFieldController::class, 'show'])->name('metier.visits.field');
        Route::put('/visites/{visit}', [VisitFieldController::class, 'save'])->name('metier.visits.save');
        Route::post('/visites/{visit}/soumettre', [VisitFieldController::class, 'submit'])->name('metier.visits.submit');
        Route::post('/visites/{visit}/photos', [VisitFieldController::class, 'uploadPhoto'])->name('metier.visits.photos.store');
        Route::get('/photos/{photo}', [VisitFieldController::class, 'photo'])->name('metier.photos.show');
        Route::delete('/photos/{photo}', [VisitFieldController::class, 'destroyPhoto'])->name('metier.photos.destroy');
    });

    // ---- Administration -------------------------------------------------------------------------
    Route::prefix('admin/metier')->name('admin.metier.')->middleware('role:super-admin|staff')->group(function () {
        Route::get('/', [HubController::class, 'index'])->name('index');

        Route::middleware('can:metier.diagnostic.view')->group(function () {
            Route::get('/diagnostics/{diagnostic}', [DiagnosticController::class, 'show'])->name('diagnostics.show');
            Route::get('/diagnostics/{diagnostic}/rapport.pdf', [DiagnosticController::class, 'pdf'])->name('diagnostics.pdf');
        });
        Route::middleware('can:metier.diagnostic.manage')->group(function () {
            Route::get('/modeles-diagnostic/nouveau', [DiagnosticController::class, 'templateCreate'])->name('templates.create');
            Route::post('/modeles-diagnostic', [DiagnosticController::class, 'templateStore'])->name('templates.store');
            Route::get('/modeles-diagnostic/{template}/modifier', [DiagnosticController::class, 'templateEdit'])->name('templates.edit');
            Route::put('/modeles-diagnostic/{template}', [DiagnosticController::class, 'templateUpdate'])->name('templates.update');
            Route::post('/diagnostics', [DiagnosticController::class, 'store'])->name('diagnostics.store');
            Route::post('/diagnostics/{diagnostic}/evaluateurs', [DiagnosticController::class, 'addEvaluator'])->name('diagnostics.evaluators.store');
            Route::delete('/evaluateurs/{evaluator}', [DiagnosticController::class, 'removeEvaluator'])->name('diagnostics.evaluators.destroy');
            Route::post('/diagnostics/{diagnostic}/finaliser', [DiagnosticController::class, 'complete'])->name('diagnostics.complete');
        });

        Route::middleware('can:metier.mystery.view')->group(function () {
            Route::get('/visites/{visit}', [MysteryController::class, 'show'])->name('visits.show');
            Route::get('/visites/{visit}/rapport.pdf', [MysteryController::class, 'pdf'])->name('visits.pdf');
        });
        Route::middleware('can:metier.mystery.manage')->group(function () {
            Route::get('/grilles/nouvelle', [MysteryController::class, 'gridCreate'])->name('grids.create');
            Route::post('/grilles', [MysteryController::class, 'gridStore'])->name('grids.store');
            Route::get('/grilles/{grid}/modifier', [MysteryController::class, 'gridEdit'])->name('grids.edit');
            Route::put('/grilles/{grid}', [MysteryController::class, 'gridUpdate'])->name('grids.update');
            Route::post('/visites', [MysteryController::class, 'store'])->name('visits.store');
            Route::delete('/visites/{visit}', [MysteryController::class, 'destroy'])->name('visits.destroy');
        });

        Route::middleware('can:metier.coaching.view')->get('/coaching/{program}', [CoachingController::class, 'show'])->name('coaching.show');
        Route::middleware('can:metier.coaching.manage')->group(function () {
            Route::post('/coaching', [CoachingController::class, 'store'])->name('coaching.store');
            Route::put('/coaching/{program}', [CoachingController::class, 'update'])->name('coaching.update');
            Route::post('/coaching/{program}/participants', [CoachingController::class, 'addParticipant'])->name('coaching.participants.store');
            Route::delete('/coaching/{program}/participants/{participant}', [CoachingController::class, 'removeParticipant'])->name('coaching.participants.destroy');
            Route::post('/coaching/{program}/seances', [CoachingController::class, 'storeSession'])->name('coaching.sessions.store');
            Route::put('/coaching/seances/{session}', [CoachingController::class, 'updateSession'])->name('coaching.sessions.update');
        });

        Route::middleware('can:metier.session.view')->group(function () {
            Route::get('/presentiel/{session}', [OnsiteController::class, 'show'])->name('onsite.show');
            Route::get('/presentiel/{session}/emargement.pdf', [OnsiteController::class, 'sheet'])->name('onsite.sheet');
            Route::get('/presentiel/participants/{participant}/attestation.pdf', [OnsiteController::class, 'certificate'])->name('onsite.certificate');
        });
        Route::middleware('can:metier.session.manage')->group(function () {
            Route::post('/presentiel', [OnsiteController::class, 'store'])->name('onsite.store');
            Route::put('/presentiel/{session}', [OnsiteController::class, 'update'])->name('onsite.update');
            Route::post('/presentiel/{session}/participants', [OnsiteController::class, 'addParticipant'])->name('onsite.participants.store');
            Route::delete('/presentiel/participants/{participant}', [OnsiteController::class, 'removeParticipant'])->name('onsite.participants.destroy');
            Route::post('/presentiel/participants/{participant}/emarger', [OnsiteController::class, 'sign'])->name('onsite.sign');
        });

        Route::middleware('can:metier.charter.view')->get('/chartes/{charter}', [CharterController::class, 'show'])->name('charters.show');
        Route::middleware('can:metier.charter.manage')->group(function () {
            Route::get('/chartes-nouvelle', [CharterController::class, 'create'])->name('charters.create');
            Route::post('/chartes', [CharterController::class, 'store'])->name('charters.store');
            Route::get('/chartes/{charter}/modifier', [CharterController::class, 'edit'])->name('charters.edit');
            Route::put('/chartes/{charter}', [CharterController::class, 'update'])->name('charters.update');
            Route::post('/chartes/{charter}/diffuser', [CharterController::class, 'distribute'])->name('charters.distribute');
        });

        Route::middleware('can:metier.survey.view')->group(function () {
            Route::get('/enquetes/{survey}', [SurveyController::class, 'show'])->name('surveys.show')->where('survey', '[0-9A-Za-z]{26}');
            Route::get('/enquetes/{survey}/export.csv', [SurveyController::class, 'export'])->name('surveys.export');
            Route::get('/indicateurs/{indicator}', [SurveyController::class, 'indicatorShow'])->name('indicators.show');
        });
        Route::middleware('can:metier.survey.manage')->group(function () {
            Route::get('/enquetes-nouvelle', [SurveyController::class, 'create'])->name('surveys.create');
            Route::post('/enquetes', [SurveyController::class, 'store'])->name('surveys.store');
            Route::get('/enquetes/{survey}/modifier', [SurveyController::class, 'edit'])->name('surveys.edit');
            Route::put('/enquetes/{survey}', [SurveyController::class, 'update'])->name('surveys.update');
            Route::put('/enquetes/{survey}/statut', [SurveyController::class, 'status'])->name('surveys.status');
            Route::post('/enquetes/{survey}/liens', [SurveyController::class, 'invite'])->name('surveys.invite');
            Route::post('/indicateurs', [SurveyController::class, 'indicatorStore'])->name('indicators.store');
            Route::post('/indicateurs/{indicator}/mesures', [SurveyController::class, 'measure'])->name('indicators.measure');
        });
    });

    // ---- Espace organisation : seulement si le module Organisation est présent ------------------
    if (class_exists(OrganizationContext::class)) {
        Route::middleware('role:organization')->prefix('organisation')->group(function () {
            Route::get('/prestations', [PrestationsController::class, 'index'])->name('organisation.metier.index');
            Route::get('/prestations/diagnostics/{diagnostic}.pdf', [PrestationsController::class, 'diagnosticPdf'])->name('organisation.metier.diagnostic.pdf');
        });
    }
});
