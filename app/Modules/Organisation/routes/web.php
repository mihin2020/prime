<?php

use App\Modules\Organisation\Http\Controllers\CertificateController;
use App\Modules\Organisation\Http\Controllers\GroupController;
use App\Modules\Organisation\Http\Controllers\InvitationController;
use App\Modules\Organisation\Http\Controllers\MemberController;
use App\Modules\Organisation\Http\Controllers\OverviewController;
use Illuminate\Support\Facades\Route;

/*
| Routes du module Organisation (déjà enveloppées par `web` + `module:organisation`).
*/

// ---- Invitation d'un collaborateur : lien signé, sans compte préalable -------------------------
Route::middleware(['signed', 'throttle:20,1'])->prefix('organisation/invitation/{member}')->group(function () {
    Route::get('/', [InvitationController::class, 'show'])->name('organisation.invitation.show');
    Route::post('/', [InvitationController::class, 'accept'])->name('organisation.invitation.accept');
});

Route::middleware(['auth', 'verified', 'role:organization'])->prefix('organisation')->name('organisation.')->group(function () {
    Route::get('/synthese', [OverviewController::class, 'summary'])->name('summary');
    Route::get('/accompagnement', [OverviewController::class, 'mission'])->name('mission');
    Route::get('/impact', [OverviewController::class, 'impact'])->name('impact');
    Route::get('/facturation', [OverviewController::class, 'billing'])->name('billing');
    Route::get('/attestations/{certificate}', [CertificateController::class, 'download'])->name('certificates.download');

    Route::get('/collaborateurs', [MemberController::class, 'index'])->name('members.index');
    Route::post('/collaborateurs', [MemberController::class, 'store'])->name('members.store');
    Route::post('/collaborateurs/import', [MemberController::class, 'import'])->name('members.import');
    Route::post('/collaborateurs/{member}/relancer', [MemberController::class, 'resend'])->name('members.resend');
    Route::delete('/collaborateurs/{member}', [MemberController::class, 'destroy'])->name('members.destroy');

    Route::get('/inscriptions-de-groupe', [GroupController::class, 'index'])->name('groups.index');
    Route::post('/inscriptions-de-groupe', [GroupController::class, 'prepare'])->name('groups.store');
    Route::post('/places/{seat}/affecter', [GroupController::class, 'assign'])->name('seats.assign');
});
