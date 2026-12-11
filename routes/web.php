<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\SpaceController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
| Routes du socle. Les routes métier sont déclarées par chaque module
| (app/Modules/<Nom>/routes/web.php) et chargées par son fournisseur.
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/mon-espace', SpaceController::class)->name('space');

    Route::prefix('admin')->name('admin.')->middleware('role:super-admin|staff')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::middleware('can:core.module.manage')->group(function () {
            Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
            Route::post('/modules/{slug}/enable', [ModuleController::class, 'enable'])->name('modules.enable');
            Route::post('/modules/{slug}/disable', [ModuleController::class, 'disable'])->name('modules.disable');
        });
    });

    Route::get('/formateur', fn () => Inertia::render('Formateur/Dashboard'))
        ->middleware('role:instructor')->name('formateur.dashboard');
    Route::get('/organisation', fn () => Inertia::render('Organisation/Dashboard'))
        ->middleware('role:organization')->name('organisation.dashboard');
    Route::get('/apprenant', fn () => Inertia::render('Apprenant/Dashboard'))
        ->name('apprenant.dashboard');
});
