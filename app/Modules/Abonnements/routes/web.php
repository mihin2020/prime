<?php

use App\Modules\Abonnements\Http\Controllers\AdminController;
use App\Modules\Abonnements\Http\Controllers\LearnerController;
use App\Modules\Abonnements\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

/*
| Routes du module Abonnements (déjà enveloppées par `web` + `module:abonnements`).
*/

Route::get('/abonnements', [PublicController::class, 'index'])->name('abonnements.index');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/apprenant/abonnement', [LearnerController::class, 'show'])->name('apprenant.subscription');
    Route::post('/apprenant/abonnement/{subscription}/annuler', [LearnerController::class, 'cancel'])->name('apprenant.subscription.cancel');

    Route::prefix('admin/abonnements')->name('admin.subscriptions.')->middleware('role:super-admin|staff')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->middleware('can:subscriptions.subscription.view')->name('index');
        Route::middleware('can:subscriptions.plan.manage')->group(function () {
            Route::post('/formules', [AdminController::class, 'store'])->name('plans.store');
            Route::put('/formules/{plan}', [AdminController::class, 'update'])->name('plans.update');
            Route::delete('/formules/{plan}', [AdminController::class, 'destroy'])->name('plans.destroy');
        });
    });
});
