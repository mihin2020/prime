<?php

use App\Modules\AdminCore\Http\Controllers\AuditController;
use App\Modules\AdminCore\Http\Controllers\ProfileController;
use App\Modules\AdminCore\Http\Controllers\RoleController;
use App\Modules\AdminCore\Http\Controllers\SettingsController;
use App\Modules\AdminCore\Http\Controllers\TranslationController;
use App\Modules\AdminCore\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
| Routes du module Administration (déjà enveloppées par `web` + `module:admin-core`).
*/

Route::middleware(['auth', 'verified'])->group(function () {
    // ---- Profil (tous rôles) -----------------------------------------------
    Route::get('/mon-profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/mon-profil', [ProfileController::class, 'update'])->name('profile.update');

    Route::prefix('admin')->name('admin.')->middleware('role:super-admin|staff')->group(function () {
        // ---- Utilisateurs ---------------------------------------------------
        Route::middleware('can:core.user.view')->group(function () {
            Route::get('/utilisateurs', [UserController::class, 'index'])->name('users.index');
            Route::get('/formateurs', [UserController::class, 'instructors'])->name('instructors.index');
            Route::get('/utilisateurs/export.csv', [UserController::class, 'export'])->name('users.export');
            Route::get('/utilisateurs/{user}', [UserController::class, 'show'])->name('users.show')->where('user', '[0-9A-Za-z]{26}');
        });
        Route::middleware('can:core.user.manage')->prefix('utilisateurs')->name('users.')->group(function () {
            Route::get('/nouveau', [UserController::class, 'create'])->name('create');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::put('/{user}/role', [UserController::class, 'changeRole'])->name('role');
            Route::post('/{user}/suspendre', [UserController::class, 'suspend'])->name('suspend');
            Route::post('/{user}/reactiver', [UserController::class, 'reactivate'])->name('reactivate');
            Route::post('/{user}/identifiants', [UserController::class, 'resendCredentials'])->name('credentials');
            Route::post('/{user}/deconnexion', [UserController::class, 'forceLogout'])->name('logout');
            Route::post('/{user}/anonymiser', [UserController::class, 'anonymize'])->name('anonymize');
        });

        // ---- Rôles et permissions ------------------------------------------
        Route::middleware('can:core.role.manage')->prefix('roles')->name('roles.')->group(function () {
            Route::get('/', [RoleController::class, 'index'])->name('index');
            Route::post('/', [RoleController::class, 'store'])->name('store');
            Route::put('/{role}', [RoleController::class, 'update'])->name('update');
            Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
        });

        // ---- Paramètres ------------------------------------------------------
        Route::middleware('can:core.setting.manage')->group(function () {
            Route::get('/parametres', [SettingsController::class, 'index'])->name('settings.index');
            Route::put('/parametres', [SettingsController::class, 'update'])->name('settings.update');
            Route::get('/traductions', [TranslationController::class, 'index'])->name('translations.index');
            Route::put('/traductions', [TranslationController::class, 'update'])->name('translations.update');
        });

        // ---- Journal d'audit -------------------------------------------------
        Route::middleware('can:core.audit.view')->group(function () {
            Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
            Route::get('/audit/export.csv', [AuditController::class, 'export'])->name('audit.export');
        });
    });
});
