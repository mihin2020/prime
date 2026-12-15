<?php

use App\Modules\Notifications\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Modules\Notifications\Http\Controllers\Admin\TemplateController;
use App\Modules\Notifications\Http\Controllers\Apprenant\AnnouncementController;
use App\Modules\Notifications\Http\Controllers\Apprenant\NotificationController;
use Illuminate\Support\Facades\Route;

/*
| Routes du module Notifications (déjà enveloppées par `web` + `module:notifications`).
*/

Route::middleware(['auth', 'verified'])->group(function () {
    // ---- Espace connecté (tous rôles) --------------------------------------
    Route::get('/apprenant/notifications', [NotificationController::class, 'index'])->name('apprenant.notifications');
    Route::post('/apprenant/notifications/lues', [NotificationController::class, 'readAll'])->name('apprenant.notifications.read-all');
    Route::post('/apprenant/notifications/{id}/lue', [NotificationController::class, 'read'])->whereUuid('id')->name('apprenant.notifications.read');
    Route::get('/apprenant/annonces', AnnouncementController::class)->name('apprenant.announcements');

    // ---- Administration ----------------------------------------------------
    Route::prefix('admin')->name('admin.')->middleware('role:super-admin|staff')->group(function () {
        Route::middleware('can:notifications.template.manage')->group(function () {
            Route::get('/notifications', [TemplateController::class, 'index'])->name('notifications.index');
            Route::put('/notifications/modeles/{template}', [TemplateController::class, 'update'])->name('notifications.templates.update');
            Route::post('/notifications/modeles/{template}/apercu', [TemplateController::class, 'preview'])->name('notifications.templates.preview');
        });

        Route::middleware('can:notifications.announcement.manage')->group(function () {
            Route::get('/annonces', [AdminAnnouncementController::class, 'index'])->name('announcements.index');
            Route::post('/annonces', [AdminAnnouncementController::class, 'store'])->name('announcements.store');
            Route::put('/annonces/{announcement}', [AdminAnnouncementController::class, 'update'])->name('announcements.update');
            Route::delete('/annonces/{announcement}', [AdminAnnouncementController::class, 'destroy'])->name('announcements.destroy');
        });
    });
});
