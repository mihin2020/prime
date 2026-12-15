<?php

use App\Modules\Certificats\Http\Controllers\Admin\CertificateController as AdminCertificateController;
use App\Modules\Certificats\Http\Controllers\Admin\TemplateController;
use App\Modules\Certificats\Http\Controllers\LearnerCertificateController;
use App\Modules\Certificats\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

/*
| Routes du module Certificats (déjà enveloppées par `web` + `module:certificats`).
*/

// ---- Vérification publique (CRT-05, §5.1) ---------------------------------
Route::middleware('throttle:certificate-verify')->group(function () {
    Route::get('/verifier-certificat', [VerificationController::class, 'form'])->name('certificates.verify.form');
    Route::get('/verifier-certificat/{code}', [VerificationController::class, 'show'])
        ->where('code', '[A-Za-z0-9\-]{1,40}')->name('certificates.verify');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // ---- Espace apprenant ------------------------------------------------
    Route::get('/apprenant/certificats', [LearnerCertificateController::class, 'index'])->name('apprenant.certificates');
    Route::get('/apprenant/certificats/{certificate}/pdf', [LearnerCertificateController::class, 'download'])->name('apprenant.certificates.download');

    // ---- Administration (CRT-01 à CRT-06) -------------------------------
    Route::prefix('admin/certificats')->name('admin.certificates.')->middleware('role:super-admin|staff')->group(function () {
        Route::middleware('can:certificates.template.manage')->prefix('modeles')->name('templates.')->group(function () {
            Route::get('/', [TemplateController::class, 'index'])->name('index');
            Route::post('/', [TemplateController::class, 'store'])->name('store');
            Route::put('/{template}', [TemplateController::class, 'update'])->name('update');
            Route::delete('/{template}', [TemplateController::class, 'destroy'])->name('destroy');
            Route::get('/{template}/apercu', [TemplateController::class, 'preview'])->name('preview');
            Route::get('/{template}/signature', [TemplateController::class, 'signature'])->name('signature');
        });

        Route::middleware('can:certificates.certificate.view')->group(function () {
            Route::get('/', [AdminCertificateController::class, 'index'])->name('index');
            Route::get('/{certificate}/pdf', [AdminCertificateController::class, 'download'])->name('download');
        });

        Route::middleware('can:certificates.certificate.manage')->group(function () {
            Route::post('/', [AdminCertificateController::class, 'store'])->name('store');
            Route::post('/{certificate}/regenerer', [AdminCertificateController::class, 'regenerate'])->name('regenerate');
            Route::post('/cohortes/{cohort}/evaluer', [AdminCertificateController::class, 'evaluateCohort'])
                ->where('cohort', '[0-9A-Za-z]{26}')->name('evaluate-cohort');

            // Révocation : nouvelle saisie du mot de passe exigée.
            Route::middleware('password.confirm')->group(function () {
                Route::get('/{certificate}/revocation', [AdminCertificateController::class, 'revokeForm'])->name('revoke.create');
                Route::post('/{certificate}/revocation', [AdminCertificateController::class, 'revoke'])->name('revoke');
            });
        });
    });
});
