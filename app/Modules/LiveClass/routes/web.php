<?php

use App\Modules\LiveClass\Http\Controllers\AdminController;
use App\Modules\LiveClass\Http\Controllers\InstructorController;
use App\Modules\LiveClass\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

/*
| Routes du module LiveClass (déjà enveloppées par `web` + `module:liveclass`).
*/

// Notifications serveur à serveur de Zoom : signature HMAC (le socle exclut « webhooks/* » du CSRF).
Route::post('/webhooks/zoom', WebhookController::class)->middleware('throttle:120,1')->name('liveclass.webhook');

Route::middleware(['auth', 'verified', 'role:super-admin|staff', 'can:live.session.manage'])
    ->prefix('admin/live')->name('admin.live.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::put('/configuration', [AdminController::class, 'settings'])->name('settings');
        Route::post('/configuration/tester', [AdminController::class, 'test'])->name('test');
        Route::post('/cohortes/{cohort}/reunions', [AdminController::class, 'createMeetings'])->name('meetings');
        Route::post('/cohortes/{cohort}/enregistrements', [AdminController::class, 'syncRecordings'])->name('recordings');
        Route::post('/seances/{session}/presence', [AdminController::class, 'recompute'])->name('recompute');
        Route::put('/participants/{participant}', [AdminController::class, 'resolve'])->name('resolve');
    });

Route::middleware(['auth', 'verified', 'role:instructor'])->group(function () {
    Route::get('/formateur/classes-en-direct', [InstructorController::class, 'index'])->name('formateur.live.index');
    Route::put('/formateur/classes-en-direct/participants/{participant}', [InstructorController::class, 'resolve'])->name('formateur.live.resolve');
});
