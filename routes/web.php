<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Auth\FirstPasswordController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SpaceController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
| Routes du socle. Les routes métier sont déclarées par chaque module
| (app/Modules/<Nom>/routes/web.php) et chargées par son fournisseur.
*/

Route::get('/langue/{locale}', LocaleController::class)->whereIn('locale', SetLocale::LOCALES)->name('locale');

// Connexion et inscription par Google (apprenants) : réponse 404 tant que le réglage n'est pas actif.
Route::middleware(['guest', 'throttle:20,1'])->group(function () {
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
});

Route::middleware('auth')->group(function () {
    Route::get('/choisir-mon-mot-de-passe', [FirstPasswordController::class, 'show'])->name('password.first');
    Route::post('/choisir-mon-mot-de-passe', [FirstPasswordController::class, 'store'])->middleware('throttle:10,1')->name('password.first.store');
});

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
