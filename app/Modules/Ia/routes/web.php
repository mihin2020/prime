<?php

use App\Modules\Ia\Http\Controllers\AdminController;
use App\Modules\Ia\Http\Controllers\ApprenantController;
use App\Modules\Ia\Http\Controllers\FormateurController;
use Illuminate\Support\Facades\Route;

/*
| Routes du module IA (déjà enveloppées par `web` + `module:ia`).
*/

Route::middleware(['auth', 'verified', 'role:super-admin|staff'])->prefix('admin/ia')->name('admin.ai.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index'); // permissions vérifiées dans le contrôleur
    Route::get('/usage.csv', [AdminController::class, 'export'])->name('export');
    Route::put('/configuration', [AdminController::class, 'settings'])->middleware('can:ia.settings.manage')->name('settings');
    Route::post('/configuration/tester', [AdminController::class, 'test'])->middleware('can:ia.settings.manage')->name('test');
});

Route::middleware(['auth', 'verified', 'role:instructor|super-admin|staff'])->prefix('formateur/ia')->name('formateur.ai.')->group(function () {
    Route::get('/', [FormateurController::class, 'index'])->name('index');
    Route::post('/generer', [FormateurController::class, 'generate'])->middleware('throttle:30,1')->name('generate');
});

Route::middleware(['auth', 'verified', 'role:student|super-admin'])->prefix('apprenant/ia')->name('apprenant.ai.')->group(function () {
    Route::get('/', [ApprenantController::class, 'index'])->name('index');
    Route::post('/question', [ApprenantController::class, 'ask'])->middleware('throttle:30,1')->name('ask');
    Route::post('/parcours', [ApprenantController::class, 'path'])->middleware('throttle:10,1')->name('path');
});
